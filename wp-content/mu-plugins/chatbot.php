<?php
/**
 * Plugin Name: Chatbot - 고객 지원 챗봇
 * Description: 규칙 기반 FAQ 챗봇 위젯 (비용 0원, 키워드 매칭 방식)
 * Version: 1.0.0
 * Author: thisgun
 */

if (!defined('ABSPATH')) exit;

// Future: Claude API integration
// define('NALKKUL_CLAUDE_API_KEY', ''); // Set in wp-config.php
// If rule-based matching fails AND API key is set, call Claude API

/**
 * AJAX handler for AI chat (Ollama / Claude)
 */
add_action('wp_ajax_nalkkul_chatbot_ai', 'nalkkul_chatbot_ai');
add_action('wp_ajax_nopriv_nalkkul_chatbot_ai', 'nalkkul_chatbot_ai');

function nalkkul_chatbot_ai() {
    check_ajax_referer('nalkkul_chatbot_nonce', 'nonce');

    $user_msg = sanitize_textarea_field($_POST['message'] ?? '');
    if (empty($user_msg)) {
        wp_send_json_error(['message' => '메시지를 입력해주세요.']);
    }

    // Rate limiting: 20 AI requests per IP per hour
    $ip = sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    $rl_key = 'nalkkul_chatai_rl_' . md5($ip);
    $rl = get_transient($rl_key);
    if ($rl && $rl >= 20) {
        wp_send_json_error(['message' => 'AI 응답 한도를 초과했습니다. 잠시 후 다시 시도해주세요.']);
    }
    set_transient($rl_key, ($rl ? $rl + 1 : 1), HOUR_IN_SECONDS);

    // Conversation history from POST
    $history = [];
    if (!empty($_POST['history'])) {
        $raw_history = json_decode(stripslashes($_POST['history']), true);
        if (is_array($raw_history)) {
            // Keep last 6 messages for context
            $raw_history = array_slice($raw_history, -6);
            foreach ($raw_history as $h) {
                $role = ($h['role'] ?? '') === 'user' ? 'user' : 'assistant';
                $content = sanitize_textarea_field($h['content'] ?? '');
                if (!empty($content)) {
                    $history[] = ['role' => $role, 'content' => $content];
                }
            }
        }
    }

    // RAG: 사용자 질문과 관련된 콘텐츠 검색
    $search_result = nalkkul_chatbot_search_formatted($user_msg);

    if ($search_result !== null) {
        // 검색 결과가 있으면: AI 호출 없이 직접 반환 (빠르고 정확)
        nalkkul_chatbot_log($user_msg, $search_result, 'search');
        wp_send_json_success(['reply' => $search_result]);
        return;
    }

    // 검색 결과 없으면: AI에게 일반 대화 위임
    $system_prompt = "당신은 '날꿀닷컴' 사이트(nalkkul.com)의 AI 도우미입니다. 사이트 정체성은 '공공데이터 기반 무료 생활 도구'입니다. 한국어로 간결하게 답변하고, 운세·게임·오락성 서비스보다 주식 분석, 부동산 실거래가, 미세먼지, 병원·약국, 사업자등록 상태조회 같은 핵심 도구를 안내하세요. 모르는 건 공식 기관 자료 확인을 권하세요.";
    $system_prompt .= "\n사이트맵: /sitemap-page/ , 문의: admin@nalkkul.com";

    $messages = [['role' => 'system', 'content' => $system_prompt]];
    $messages = array_merge($messages, $history);
    $messages[] = ['role' => 'user', 'content' => $user_msg];

    $ai_engine = defined('NALKKUL_CHATBOT_AI') ? NALKKUL_CHATBOT_AI : '';

    if ($ai_engine === 'ollama') {
        $reply = nalkkul_chatbot_call_ollama($messages);
    } elseif ($ai_engine === 'claude') {
        $reply = nalkkul_chatbot_call_claude($messages);
    } else {
        wp_send_json_error(['message' => 'AI 엔진이 설정되지 않았습니다.']);
        return;
    }

    if (is_wp_error($reply)) {
        nalkkul_chatbot_log($user_msg, $reply->get_error_message(), 'error');
        wp_send_json_error(['message' => $reply->get_error_message()]);
    } else {
        nalkkul_chatbot_log($user_msg, $reply, 'ai');
        wp_send_json_success(['reply' => $reply]);
    }
}

function nalkkul_chatbot_call_ollama($messages) {
    $url = defined('NALKKUL_OLLAMA_URL') ? NALKKUL_OLLAMA_URL : '';
    $model = defined('NALKKUL_OLLAMA_MODEL') ? NALKKUL_OLLAMA_MODEL : 'qwen2.5:14b';

    if (empty($url)) {
        return new WP_Error('no_url', 'Ollama URL이 설정되지 않았습니다.');
    }

    $response = wp_remote_post($url . '/api/chat', [
        'timeout' => 120,
        'headers' => ['Content-Type' => 'application/json'],
        'body' => json_encode([
            'model' => $model,
            'messages' => $messages,
            'stream' => false,
            'options' => ['num_ctx' => 2048, 'num_predict' => 512],
        ]),
    ]);

    if (is_wp_error($response)) {
        return new WP_Error('api_fail', 'AI 서버에 연결할 수 없습니다. 잠시 후 다시 시도해주세요.');
    }

    $code = wp_remote_retrieve_response_code($response);
    if ($code !== 200) {
        return new WP_Error('api_fail', 'AI 서버 오류 (HTTP ' . $code . ')');
    }

    $body = json_decode(wp_remote_retrieve_body($response), true);
    return $body['message']['content'] ?? 'AI 응답을 생성하지 못했습니다.';
}

function nalkkul_chatbot_call_claude($messages) {
    $api_key = defined('NALKKUL_CLAUDE_API_KEY') ? NALKKUL_CLAUDE_API_KEY : '';

    if (empty($api_key)) {
        return new WP_Error('no_key', 'Claude API 키가 설정되지 않았습니다.');
    }

    // Extract system message
    $system = '';
    $chat_messages = [];
    foreach ($messages as $msg) {
        if ($msg['role'] === 'system') {
            $system = $msg['content'];
        } else {
            $chat_messages[] = $msg;
        }
    }

    $response = wp_remote_post('https://api.anthropic.com/v1/messages', [
        'timeout' => 60,
        'headers' => [
            'Content-Type' => 'application/json',
            'x-api-key' => $api_key,
            'anthropic-version' => '2023-06-01',
        ],
        'body' => json_encode([
            'model' => 'claude-haiku-4-5-20251001',
            'max_tokens' => 500,
            'system' => $system,
            'messages' => $chat_messages,
        ]),
    ]);

    if (is_wp_error($response)) {
        return new WP_Error('api_fail', 'Claude API 연결 실패');
    }

    $body = json_decode(wp_remote_retrieve_body($response), true);
    return $body['content'][0]['text'] ?? 'AI 응답을 생성하지 못했습니다.';
}

function nalkkul_chatbot_is_public_result($post) {
    if (!$post instanceof WP_Post) {
        return false;
    }

    if (get_post_meta($post->ID, '_yoast_wpseo_meta-robots-noindex', true) === '1') {
        return false;
    }

    if ($post->post_type === 'page') {
        $allowed_pages = [
            'home',
            'sitemap-page',
            'stock-analysis',
            'real-estate',
            'rent-price',
            'air-quality',
            'hospital',
            'pharmacy',
            'biz-check',
            'company-info',
            'about',
            'contact',
        ];

        return in_array($post->post_name, $allowed_pages, true);
    }

    return true;
}

/**
 * RAG: Search and return formatted result (no AI needed)
 * Returns null if no results found
 */
function nalkkul_chatbot_search_formatted($user_msg) {
    // 검색 의도 감지
    $search_triggers = ['검색', '찾아', '추천', '관련', '최근 글', '최신 글', '올라온 글', '업데이트', '볼만한', '읽을만한'];
    $is_search = false;
    foreach ($search_triggers as $t) {
        if (mb_strpos($user_msg, $t) !== false) { $is_search = true; break; }
    }
    if (!$is_search) return null;

    // 불용어 제거
    $stopwords = ['검색', '찾아줘', '찾아', '알려줘', '알려', '추천해줘', '추천', '해줘', '해주세요', '보여줘',
                  '관련', '있어', '있나', '뭐야', '뭐가', '어떤', '최근', '오늘', '글', '좀', '에', '은', '는',
                  '이', '가', '을', '를', '의', '로', '와', '과', '도', '에서', '대한', '볼만한', '읽을만한'];
    $kw = $user_msg;
    foreach ($stopwords as $sw) { $kw = str_replace($sw, ' ', $kw); }
    $kw = trim(preg_replace('/\s+/', ' ', $kw));
    if (mb_strlen($kw) < 2) $kw = $user_msg;

    // 블로그 글 검색
    $posts = get_posts([
        'post_type' => 'post',
        'post_status' => 'publish',
        's' => $kw,
        'posts_per_page' => 5,
    ]);

    // 카테고리 매칭
    if (empty($posts)) {
        $categories = get_categories(['hide_empty' => true]);
        foreach ($categories as $cat) {
            if (mb_strpos($user_msg, $cat->name) !== false || mb_strpos($kw, $cat->name) !== false) {
                $posts = get_posts([
                    'post_type' => 'post',
                    'post_status' => 'publish',
                    'category' => $cat->term_id,
                    'posts_per_page' => 5,
                    'orderby' => 'date',
                    'order' => 'DESC',
                ]);
                break;
            }
        }
    }

    // 페이지 검색
    if (empty($posts)) {
        $posts = get_posts([
            'post_type' => 'page',
            'post_status' => 'publish',
            's' => $kw,
            'posts_per_page' => 5,
        ]);
    }

    $posts = array_values(array_filter($posts, 'nalkkul_chatbot_is_public_result'));

    if (empty($posts)) return null;

    // 포맷팅
    $reply = "관련 페이지를 찾았습니다.\n\n";
    $idx = 1;
    foreach ($posts as $p) {
        $title = $p->post_title;
        $url = urldecode(wp_make_link_relative(get_permalink($p->ID)));
        $reply .= "{$idx}. {$title}\n→ {$url}\n\n";
        $idx++;
    }
    $reply .= "원하는 페이지를 클릭해서 확인해보세요.";

    return $reply;
}

/**
 * RAG: Search site content based on user message (for AI context)
 */
function nalkkul_chatbot_search_content($user_msg) {
    // 검색 관련 키워드 감지
    $search_triggers = ['검색', '찾아', '알려', '추천', '관련', '있어', '있나', '뭐야', '뭐가', '어디', '어떤', '최근', '글', '포스트', '기사'];
    $is_search = false;
    foreach ($search_triggers as $trigger) {
        if (mb_strpos($user_msg, $trigger) !== false) {
            $is_search = true;
            break;
        }
    }

    // 검색 의도가 없으면 스킵
    if (!$is_search) return '';

    // 불용어 제거하여 검색 키워드 추출
    $stopwords = ['검색', '찾아줘', '찾아', '알려줘', '알려', '추천해줘', '추천', '해줘', '해주세요', '보여줘',
                  '관련', '있어', '있나', '있나요', '뭐야', '뭐가', '어디', '어떤', '최근', '오늘', '글',
                  '포스트', '기사', '블로그', '좀', '에', '은', '는', '이', '가', '을', '를', '의', '로', '와', '과',
                  '도', '에서', '대한', '대해', '관한', '것', '수', '좋을까', '볼만한', '읽을만한'];

    $clean_msg = $user_msg;
    foreach ($stopwords as $sw) {
        $clean_msg = str_replace($sw, ' ', $clean_msg);
    }
    $clean_msg = trim(preg_replace('/\s+/', ' ', $clean_msg));

    if (mb_strlen($clean_msg) < 2) {
        // 키워드가 너무 짧으면 원본 메시지에서 명사 추출 시도
        $clean_msg = $user_msg;
    }

    $context = '';

    // 1. 키워드로 블로그 글 검색
    $search_results = new WP_Query([
        'post_type' => 'post',
        'post_status' => 'publish',
        's' => $clean_msg,
        'posts_per_page' => 3,
        'orderby' => 'relevance',
    ]);

    if ($search_results->have_posts()) {
        $context .= "아래 검색 결과를 모두 번호와 URL 포함하여 안내하세요:\n";
        $idx = 1;
        while ($search_results->have_posts()) {
            $search_results->the_post();
            $title = get_the_title();
            $url = urldecode(wp_make_link_relative(get_permalink()));
            $context .= "{$idx}. {$title} → {$url}\n";
            $idx++;
        }
        wp_reset_postdata();
    }

    // 2. 카테고리명으로 매칭
    $categories = get_categories(['hide_empty' => true]);
    $matched_cat = null;
    foreach ($categories as $cat) {
        if (mb_strpos($user_msg, $cat->name) !== false ||
            mb_strpos($clean_msg, $cat->name) !== false) {
            $matched_cat = $cat;
            break;
        }
    }

    // 카테고리 매칭은 되었지만 검색 결과가 없을 때
    if ($matched_cat && !$search_results->have_posts()) {
        $cat_posts = get_posts([
            'post_type' => 'post',
            'post_status' => 'publish',
            'category' => $matched_cat->term_id,
            'posts_per_page' => 3,
            'orderby' => 'date',
            'order' => 'DESC',
        ]);
        if (!empty($cat_posts)) {
            $context .= "\"{$matched_cat->name}\" 카테고리의 최신 글:\n\n";
            $idx = 1;
            foreach ($cat_posts as $p) {
                $url = urldecode(wp_make_link_relative(get_permalink($p->ID)));
                $date = get_the_date('Y-m-d', $p->ID);
                $context .= "{$idx}. {$p->post_title} → {$url}\n";
                $idx++;
            }
        }
    }

    // 3. 서비스 페이지 검색
    if (empty($context)) {
        $page_results = new WP_Query([
            'post_type' => 'page',
            'post_status' => 'publish',
            's' => $clean_msg,
            'posts_per_page' => 3,
        ]);
        if ($page_results->have_posts()) {
            $context .= "관련 서비스 페이지:\n\n";
            $idx = 1;
            while ($page_results->have_posts()) {
                $page_results->the_post();
                $title = get_the_title();
                $url = urldecode(wp_make_link_relative(get_permalink()));
                $context .= "{$idx}. {$title} → {$url}\n";
                $idx++;
            }
            wp_reset_postdata();
        }
    }

    return $context;
}

/**
 * Dynamic context: recent posts, stats, etc.
 * Cached for 30 minutes to avoid DB overhead
 */
function nalkkul_chatbot_get_dynamic_context() {
    $cached = get_transient('nalkkul_chatbot_context');
    if (false !== $cached) return $cached;

    $context = "현재 날짜: " . date('Y년 m월 d일') . "\n\n";

    // 오늘 발행된 글
    $today_posts = get_posts([
        'post_type' => 'post',
        'post_status' => 'publish',
        'date_query' => [['after' => date('Y-m-d 00:00:00'), 'before' => date('Y-m-d 23:59:59'), 'inclusive' => true]],
        'posts_per_page' => 10,
    ]);
    if (!empty($today_posts)) {
        $context .= "오늘 발행된 글:\n";
        foreach ($today_posts as $p) {
            $cats = wp_get_post_categories($p->ID, ['fields' => 'names']);
            $cat = !empty($cats) ? $cats[0] : '';
            $url = urldecode(wp_make_link_relative(get_permalink($p->ID)));
            $context .= "- [{$cat}] {$p->post_title} → {$url}\n";
        }
    } else {
        $context .= "오늘 발행된 글: 없음 (가장 최근 글을 안내하세요)\n";
    }

    // 최근 5개 글
    $recent_posts = get_posts([
        'post_type' => 'post',
        'post_status' => 'publish',
        'posts_per_page' => 3,
        'orderby' => 'date',
        'order' => 'DESC',
    ]);
    $context .= "\n최근 발행된 글 (최신순):\n";
    foreach ($recent_posts as $p) {
        $date = get_the_date('Y-m-d', $p->ID);
        $cats = wp_get_post_categories($p->ID, ['fields' => 'names']);
        $cat = !empty($cats) ? $cats[0] : '';
        $url = urldecode(wp_make_link_relative(get_permalink($p->ID)));
        $context .= "- [{$date}] [{$cat}] {$p->post_title} → {$url}\n";
    }

    // 사이트 통계
    $total_posts = wp_count_posts();
    $total_pages = wp_count_posts('page');
    $total_users = count_users();
    $context .= "\n사이트 통계:\n";
    $context .= "- 총 블로그 글: " . ($total_posts->publish ?? 0) . "개\n";
    $context .= "- 총 서비스 페이지: " . ($total_pages->publish ?? 0) . "개\n";
    $context .= "- 총 회원 수: " . ($total_users['total_users'] ?? 0) . "명\n";

    // 카테고리별 글 수
    $categories = get_categories(['hide_empty' => true]);
    if (!empty($categories)) {
        $context .= "\n카테고리별 글 수:\n";
        foreach ($categories as $cat) {
            $context .= "- {$cat->name}: {$cat->count}개\n";
        }
    }

    set_transient('nalkkul_chatbot_context', $context, 30 * MINUTE_IN_SECONDS);
    return $context;
}

/**
 * Chat log DB table creation
 */
function nalkkul_chatbot_create_log_table() {
    global $wpdb;
    $table = $wpdb->prefix . 'chatbot_logs';
    if ($wpdb->get_var("SHOW TABLES LIKE '{$table}'") === $table) return;

    $charset = $wpdb->get_charset_collate();
    $wpdb->query("CREATE TABLE {$table} (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_message TEXT NOT NULL,
        bot_response TEXT NOT NULL,
        response_type VARCHAR(20) DEFAULT 'rule',
        ip_address VARCHAR(45) DEFAULT '',
        user_id BIGINT UNSIGNED DEFAULT 0,
        response_time FLOAT DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) {$charset};");
}
add_action('init', 'nalkkul_chatbot_create_log_table');

/**
 * Save chat log
 */
function nalkkul_chatbot_log($question, $answer, $type = 'rule', $time = 0) {
    global $wpdb;
    $wpdb->insert($wpdb->prefix . 'chatbot_logs', [
        'user_message'  => mb_substr($question, 0, 1000),
        'bot_response'  => mb_substr($answer, 0, 2000),
        'response_type' => $type,
        'ip_address'    => '',
        'user_id'       => 0,
        'response_time' => $time,
        'created_at'    => current_time('mysql'),
    ]);
}

/**
 * Keep support-chat content only for the documented quality-review period.
 * IP addresses and account identifiers are not retained in the log table.
 */
function nalkkul_chatbot_cleanup_old_logs() {
    global $wpdb;

    $cutoff = current_datetime()->modify( '-90 days' )->format( 'Y-m-d H:i:s' );
    $table  = $wpdb->prefix . 'chatbot_logs';

    $wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE created_at < %s", $cutoff ) );
    $wpdb->query( "UPDATE {$table} SET ip_address = '', user_id = 0 WHERE ip_address <> '' OR user_id <> 0" );
}
add_action( 'nalkkul_chatbot_cleanup_logs', 'nalkkul_chatbot_cleanup_old_logs' );

function nalkkul_chatbot_schedule_log_cleanup() {
    if ( ! wp_next_scheduled( 'nalkkul_chatbot_cleanup_logs' ) ) {
        wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'nalkkul_chatbot_cleanup_logs' );
    }
}
add_action( 'init', 'nalkkul_chatbot_schedule_log_cleanup' );

/**
 * AJAX: Log rule-based responses from JS
 */
add_action('wp_ajax_nalkkul_chatbot_log', 'nalkkul_chatbot_log_ajax');
add_action('wp_ajax_nopriv_nalkkul_chatbot_log', 'nalkkul_chatbot_log_ajax');

function nalkkul_chatbot_log_ajax() {
    check_ajax_referer('nalkkul_chatbot_nonce', 'nonce');
    $q = sanitize_textarea_field($_POST['question'] ?? '');
    $a = sanitize_textarea_field($_POST['answer'] ?? '');
    if (!empty($q)) {
        nalkkul_chatbot_log($q, $a, 'rule');
    }
    wp_send_json_success();
}

/**
 * Admin page: 챗봇 대화 로그
 */
add_action('admin_menu', function() {
    add_menu_page(
        '챗봇 대화 로그',
        '💬 챗봇 로그',
        'manage_options',
        'chatbot-logs',
        'nalkkul_chatbot_logs_page',
        'dashicons-format-chat',
        58
    );
});

function nalkkul_chatbot_logs_page() {
    // 브라우저 캐시 방지
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');

    global $wpdb;
    $table = $wpdb->prefix . 'chatbot_logs';

    // 삭제 처리
    if (isset($_POST['delete_all']) && check_admin_referer('chatbot_logs_action')) {
        $wpdb->query("TRUNCATE TABLE {$table}");
        echo '<div class="notice notice-success"><p>모든 로그가 삭제되었습니다.</p></div>';
    }
    if (isset($_GET['delete_id']) && check_admin_referer('chatbot_delete_' . $_GET['delete_id'])) {
        $wpdb->delete($table, ['id' => intval($_GET['delete_id'])]);
        echo '<div class="notice notice-success"><p>삭제되었습니다.</p></div>';
    }

    // CSV 내보내기
    if (isset($_POST['export_csv']) && check_admin_referer('chatbot_logs_action')) {
        $rows = $wpdb->get_results("SELECT * FROM {$table} ORDER BY created_at DESC", ARRAY_A);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=chatbot_logs_' . date('Ymd') . '.csv');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM
        fputcsv($out, ['ID', '질문', '답변', '유형', 'IP', '회원ID', '응답시간', '날짜']);
        foreach ($rows as $r) {
            fputcsv($out, $r);
        }
        fclose($out);
        exit;
    }

    // 필터
    $type_filter = sanitize_text_field($_GET['type'] ?? '');
    $search = sanitize_text_field($_GET['s'] ?? '');
    $page = max(1, intval($_GET['paged'] ?? 1));
    $per_page = 30;
    $offset = ($page - 1) * $per_page;

    $where = "WHERE 1=1";
    if ($type_filter) $where .= $wpdb->prepare(" AND response_type = %s", $type_filter);
    if ($search) $where .= $wpdb->prepare(" AND (user_message LIKE %s OR bot_response LIKE %s)", "%{$search}%", "%{$search}%");

    $total = $wpdb->get_var("SELECT COUNT(*) FROM {$table} {$where}");
    $logs = $wpdb->get_results("SELECT * FROM {$table} {$where} ORDER BY created_at DESC LIMIT {$per_page} OFFSET {$offset}");
    $total_pages = ceil($total / $per_page);

    // 통계
    $stats_total = $wpdb->get_var("SELECT COUNT(*) FROM {$table}");
    $stats_ai = $wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE response_type = 'ai'");
    $stats_rule = $wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE response_type = 'rule'");
    $stats_error = $wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE response_type = 'error'");
    $stats_today = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE DATE(created_at) = %s", current_time('Y-m-d')));

    ?>
    <div class="wrap">
        <h1>💬 챗봇 대화 로그</h1>

        <div style="display:flex;gap:12px;margin:16px 0;flex-wrap:wrap;">
            <div style="background:#fff;padding:16px 24px;border-radius:8px;border-left:4px solid #3498db;box-shadow:0 1px 3px rgba(0,0,0,.1);">
                <div style="font-size:28px;font-weight:800;color:#3498db;" data-stat="total"><?php echo number_format($stats_total); ?></div>
                <div style="color:#888;font-size:13px;">전체 대화</div>
            </div>
            <div style="background:#fff;padding:16px 24px;border-radius:8px;border-left:4px solid #e67e22;box-shadow:0 1px 3px rgba(0,0,0,.1);">
                <div style="font-size:28px;font-weight:800;color:#e67e22;" data-stat="today"><?php echo number_format($stats_today); ?></div>
                <div style="color:#888;font-size:13px;">오늘</div>
            </div>
            <div style="background:#fff;padding:16px 24px;border-radius:8px;border-left:4px solid #9b59b6;box-shadow:0 1px 3px rgba(0,0,0,.1);">
                <div style="font-size:28px;font-weight:800;color:#9b59b6;" data-stat="ai"><?php echo number_format($stats_ai); ?></div>
                <div style="color:#888;font-size:13px;">AI 응답</div>
            </div>
            <div style="background:#fff;padding:16px 24px;border-radius:8px;border-left:4px solid #27ae60;box-shadow:0 1px 3px rgba(0,0,0,.1);">
                <div style="font-size:28px;font-weight:800;color:#27ae60;" data-stat="rule"><?php echo number_format($stats_rule); ?></div>
                <div style="color:#888;font-size:13px;">규칙 기반</div>
            </div>
            <div style="background:#fff;padding:16px 24px;border-radius:8px;border-left:4px solid #e74c3c;box-shadow:0 1px 3px rgba(0,0,0,.1);">
                <div style="font-size:28px;font-weight:800;color:#e74c3c;" data-stat="error"><?php echo number_format($stats_error); ?></div>
                <div style="color:#888;font-size:13px;">오류</div>
            </div>
        </div>

        <div style="display:flex;gap:8px;margin:16px 0;align-items:center;flex-wrap:wrap;">
            <form method="get" action="" style="display:flex;gap:8px;align-items:center;">
                <input type="hidden" name="page" value="chatbot-logs" />
                <input type="text" name="s" value="<?php echo esc_attr($search); ?>" placeholder="검색..." class="regular-text" />
                <select name="type">
                    <option value="">전체 유형</option>
                    <option value="ai" <?php selected($type_filter, 'ai'); ?>>AI 응답</option>
                    <option value="rule" <?php selected($type_filter, 'rule'); ?>>규칙 기반</option>
                    <option value="error" <?php selected($type_filter, 'error'); ?>>오류</option>
                </select>
                <button type="submit" class="button">필터</button>
            </form>
            <form method="post" action="" style="display:flex;gap:8px;">
                <?php wp_nonce_field('chatbot_logs_action'); ?>
                <button type="submit" name="export_csv" class="button">📥 CSV 내보내기</button>
                <button type="submit" name="delete_all" class="button" style="color:#e74c3c;" onclick="return confirm('모든 로그를 삭제하시겠습니까?');">🗑️ 전체 삭제</button>
            </form>
        </div>

        <table class="wp-list-table widefat fixed striped" style="margin-top:12px;">
            <thead>
                <tr>
                    <th style="width:40px;">ID</th>
                    <th style="width:80px;">유형</th>
                    <th style="width:30%;">질문</th>
                    <th style="width:35%;">답변</th>
                    <th style="width:90px;">IP</th>
                    <th style="width:50px;">회원</th>
                    <th style="width:140px;">날짜</th>
                    <th style="width:50px;">삭제</th>
                </tr>
            </thead>
            <tbody id="tg-logs-tbody">
                <tr><td colspan="8" style="text-align:center;padding:40px;color:#999;">로그를 불러오는 중...</td></tr>
            </tbody>
        </table>

        <div id="tg-logs-pagination" class="tablenav" style="display:none;"></div>

        <script>
        (function(){
            var nonce = '<?php echo wp_create_nonce("chatbot_logs_ajax"); ?>';
            var ajaxUrl = '<?php echo admin_url("admin-ajax.php"); ?>';

            function loadLogs() {
                var params = new URLSearchParams(window.location.search);
                var fd = new FormData();
                fd.append('action', 'nalkkul_chatbot_get_logs');
                fd.append('nonce', nonce);
                fd.append('s', params.get('s') || '');
                fd.append('type', params.get('type') || '');
                fd.append('paged', params.get('paged') || '1');

                fetch(ajaxUrl, {method:'POST', body:fd})
                .then(function(r){return r.json();})
                .then(function(res){
                    if(res.success) {
                        document.getElementById('tg-logs-tbody').innerHTML = res.data.html;
                        // 통계 업데이트
                        var s = res.data.stats;
                        var cards = document.querySelectorAll('[data-stat]');
                        cards.forEach(function(c){
                            var key = c.getAttribute('data-stat');
                            if(s[key] !== undefined) c.textContent = Number(s[key]).toLocaleString();
                        });
                    }
                });
            }

            // 페이지 로드 시 + 포커스 시 자동 갱신
            loadLogs();
            window.addEventListener('focus', loadLogs);
        })();
        </script>
    </div>
    <?php
}

/**
 * AJAX: Load chatbot logs for admin page (no cache)
 */
add_action('wp_ajax_nalkkul_chatbot_get_logs', 'nalkkul_chatbot_get_logs_ajax');

function nalkkul_chatbot_get_logs_ajax() {
    if (!current_user_can('manage_options')) wp_send_json_error();
    check_ajax_referer('chatbot_logs_ajax', 'nonce');

    global $wpdb;
    $table = $wpdb->prefix . 'chatbot_logs';

    $type_filter = sanitize_text_field($_POST['type'] ?? '');
    $search = sanitize_text_field($_POST['s'] ?? '');
    $page = max(1, intval($_POST['paged'] ?? 1));
    $per_page = 30;
    $offset = ($page - 1) * $per_page;

    $where = "WHERE 1=1";
    if ($type_filter) $where .= $wpdb->prepare(" AND response_type = %s", $type_filter);
    if ($search) $where .= $wpdb->prepare(" AND (user_message LIKE %s OR bot_response LIKE %s)", "%{$search}%", "%{$search}%");

    $logs = $wpdb->get_results("SELECT * FROM {$table} {$where} ORDER BY created_at DESC LIMIT {$per_page} OFFSET {$offset}");

    $badge_colors = ['ai' => '#9b59b6', 'rule' => '#27ae60', 'error' => '#e74c3c', 'search' => '#3498db'];
    $badge_labels = ['ai' => 'AI', 'rule' => '규칙', 'error' => '오류', 'search' => '검색'];

    $html = '';
    if (empty($logs)) {
        $html = '<tr><td colspan="8" style="text-align:center;padding:40px;color:#999;">대화 로그가 없습니다.</td></tr>';
    } else {
        foreach ($logs as $log) {
            $c = $badge_colors[$log->response_type] ?? '#888';
            $l = $badge_labels[$log->response_type] ?? $log->response_type;
            $del_url = wp_nonce_url(admin_url('admin.php?page=chatbot-logs&delete_id=' . $log->id), 'chatbot_delete_' . $log->id);
            $html .= '<tr>'
                . '<td>' . $log->id . '</td>'
                . '<td><span style="background:' . $c . ';color:#fff;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:700;">' . $l . '</span></td>'
                . '<td style="word-break:break-word;">' . esc_html(mb_substr($log->user_message, 0, 100)) . '</td>'
                . '<td style="word-break:break-word;font-size:12px;color:#555;">' . esc_html(mb_substr($log->bot_response, 0, 150)) . '</td>'
                . '<td style="font-size:11px;color:#888;">' . esc_html($log->ip_address) . '</td>'
                . '<td>' . ($log->user_id ?: '-') . '</td>'
                . '<td style="font-size:12px;">' . esc_html($log->created_at) . '</td>'
                . '<td><a href="' . $del_url . '" onclick="return confirm(\'삭제?\');" style="color:#e74c3c;">삭제</a></td>'
                . '</tr>';
        }
    }

    $stats = [
        'total' => $wpdb->get_var("SELECT COUNT(*) FROM {$table}"),
        'today' => $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE DATE(created_at) = %s", current_time('Y-m-d'))),
        'ai'    => $wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE response_type = 'ai'"),
        'rule'  => $wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE response_type = 'rule'"),
        'error' => $wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE response_type = 'error'"),
    ];

    wp_send_json_success(['html' => $html, 'stats' => $stats]);
}

/**
 * AJAX handler for contact form submission
 */
add_action('wp_ajax_nalkkul_chatbot_contact', 'nalkkul_chatbot_contact');
add_action('wp_ajax_nopriv_nalkkul_chatbot_contact', 'nalkkul_chatbot_contact');

function nalkkul_chatbot_contact() {
    check_ajax_referer('nalkkul_chatbot_nonce', 'nonce');

    $name    = sanitize_text_field($_POST['name'] ?? '');
    $email   = sanitize_email($_POST['email'] ?? '');
    $message = sanitize_textarea_field($_POST['message'] ?? '');

    if (empty($name) || empty($email) || empty($message)) {
        wp_send_json_error(['message' => '모든 항목을 입력해주세요.']);
    }

    $to      = 'thisgun@naver.com';
    $subject = "[날꿀닷컴] 챗봇 문의 - {$name}님";
    $body    = "이름: {$name}\n이메일: {$email}\n\n문의 내용:\n{$message}";
    $headers = ['Reply-To: ' . $email];

    $sent = wp_mail($to, $subject, $body, $headers);

    if ($sent) {
        wp_send_json_success(['message' => '문의가 접수되었습니다!']);
    } else {
        wp_send_json_error(['message' => '전송에 실패했습니다. 잠시 후 다시 시도해주세요.']);
    }
}

/**
 * Enqueue chatbot assets on front-end only
 */
add_action('wp_footer', 'nalkkul_chatbot_render', 99);

function nalkkul_chatbot_render() {
    if (is_admin()) return;

    $nonce = wp_create_nonce('nalkkul_chatbot_nonce');
    $ajax_url = admin_url('admin-ajax.php');
    $ai_engine = defined('NALKKUL_CHATBOT_AI') ? NALKKUL_CHATBOT_AI : '';
    ?>

<!-- Chatbot CSS -->
<style>
/* ===== Chat Toggle Button ===== */
#tg-chatbot-toggle {
    position: fixed;
    bottom: 80px;
    right: 20px;
    width: 56px;
    height: 56px;
    border-radius: 50%;
    background: linear-gradient(135deg, #3498db, #2980b9);
    border: none;
    cursor: pointer;
    z-index: 9998;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 26px;
    box-shadow: 0 4px 15px rgba(52, 152, 219, 0.4);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    line-height: 1;
}
#tg-chatbot-toggle:hover {
    transform: scale(1.1);
    box-shadow: 0 6px 20px rgba(52, 152, 219, 0.6);
}
#tg-chatbot-toggle .tg-chat-badge {
    position: absolute;
    top: -2px;
    right: -2px;
    width: 20px;
    height: 20px;
    background: #e74c3c;
    color: #fff;
    font-size: 12px;
    font-weight: 700;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: -apple-system, BlinkMacSystemFont, sans-serif;
}

/* Pulse animation */
@keyframes tg-pulse {
    0% { box-shadow: 0 0 0 0 rgba(52, 152, 219, 0.5); }
    70% { box-shadow: 0 0 0 15px rgba(52, 152, 219, 0); }
    100% { box-shadow: 0 0 0 0 rgba(52, 152, 219, 0); }
}
#tg-chatbot-toggle.tg-pulse {
    animation: tg-pulse 2s infinite;
}

/* ===== Chat Window ===== */
#tg-chatbot-window {
    position: fixed;
    bottom: 150px;
    right: 20px;
    width: 370px;
    height: 520px;
    border-radius: 16px;
    background: #f5f5f5;
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.15);
    display: none;
    flex-direction: column;
    z-index: 9998;
    overflow: hidden;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
    opacity: 0;
    transform: translateY(20px);
    transition: opacity 0.3s ease, transform 0.3s ease;
}
#tg-chatbot-window.tg-open {
    display: flex;
    opacity: 1;
    transform: translateY(0);
}

/* Header */
#tg-chatbot-window .tg-chat-header {
    background: linear-gradient(135deg, #3498db, #2980b9);
    color: #fff;
    padding: 14px 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-shrink: 0;
}
#tg-chatbot-window .tg-chat-header-title {
    font-size: 15px;
    font-weight: 600;
}
#tg-chatbot-window .tg-chat-close {
    background: none;
    border: none;
    color: #fff;
    font-size: 22px;
    cursor: pointer;
    padding: 0;
    line-height: 1;
    opacity: 0.8;
    transition: opacity 0.2s;
}
#tg-chatbot-window .tg-chat-close:hover {
    opacity: 1;
}

/* Messages area */
#tg-chatbot-window .tg-chat-messages {
    flex: 1;
    overflow-y: auto;
    padding: 16px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
#tg-chatbot-window .tg-chat-messages::-webkit-scrollbar {
    width: 5px;
}
#tg-chatbot-window .tg-chat-messages::-webkit-scrollbar-track {
    background: transparent;
}
#tg-chatbot-window .tg-chat-messages::-webkit-scrollbar-thumb {
    background: #ccc;
    border-radius: 3px;
}

/* Message bubbles */
.tg-chat-msg {
    max-width: 85%;
    padding: 10px 14px;
    font-size: 13.5px;
    line-height: 1.5;
    word-break: break-word;
    white-space: pre-line;
}
.tg-chat-msg.tg-bot {
    background: #fff;
    color: #333;
    border-radius: 0 12px 12px 12px;
    align-self: flex-start;
    box-shadow: 0 1px 3px rgba(0,0,0,0.08);
}
.tg-chat-msg.tg-user {
    background: #3498db;
    color: #fff;
    border-radius: 12px 0 12px 12px;
    align-self: flex-end;
}

/* Typing indicator */
.tg-typing {
    display: flex;
    gap: 4px;
    padding: 10px 14px;
    align-self: flex-start;
}
.tg-typing span {
    width: 8px;
    height: 8px;
    background: #bbb;
    border-radius: 50%;
    animation: tg-bounce 1.4s infinite ease-in-out both;
}
.tg-typing span:nth-child(1) { animation-delay: -0.32s; }
.tg-typing span:nth-child(2) { animation-delay: -0.16s; }
@keyframes tg-bounce {
    0%, 80%, 100% { transform: scale(0); }
    40% { transform: scale(1); }
}

/* Buttons / chips */
.tg-chat-buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 8px;
}
.tg-chat-buttons button {
    background: #e8f4fd;
    color: #2980b9;
    border: 1px solid #bee0f5;
    border-radius: 20px;
    padding: 6px 14px;
    font-size: 12.5px;
    cursor: pointer;
    transition: background 0.2s, transform 0.1s;
    font-family: inherit;
    white-space: nowrap;
}
.tg-chat-buttons button:hover {
    background: #d0ebfa;
    transform: translateY(-1px);
}

/* Links */
.tg-chat-links {
    display: flex;
    flex-direction: column;
    gap: 4px;
    margin-top: 8px;
}
.tg-chat-links a {
    color: #2980b9;
    text-decoration: none;
    font-size: 13px;
    padding: 4px 0;
    transition: color 0.2s;
}
.tg-chat-links a:hover {
    color: #1a5276;
    text-decoration: underline;
}

/* Contact form in chat */
.tg-chat-contact-form {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin-top: 10px;
}
.tg-chat-contact-form input,
.tg-chat-contact-form textarea {
    width: 100%;
    padding: 8px 10px;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 13px;
    font-family: inherit;
    box-sizing: border-box;
    outline: none;
    transition: border-color 0.2s;
}
.tg-chat-contact-form input:focus,
.tg-chat-contact-form textarea:focus {
    border-color: #3498db;
}
.tg-chat-contact-form textarea {
    height: 60px;
    resize: none;
}
.tg-chat-contact-form button {
    background: linear-gradient(135deg, #3498db, #2980b9);
    color: #fff;
    border: none;
    border-radius: 8px;
    padding: 8px;
    font-size: 13px;
    cursor: pointer;
    font-family: inherit;
    font-weight: 600;
    transition: opacity 0.2s;
}
.tg-chat-contact-form button:hover {
    opacity: 0.9;
}
.tg-chat-contact-form button:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

/* Input area */
#tg-chatbot-window .tg-chat-input-area {
    display: flex;
    align-items: center;
    padding: 10px 12px;
    border-top: 1px solid #e0e0e0;
    background: #fff;
    flex-shrink: 0;
    gap: 8px;
}
#tg-chatbot-window .tg-chat-input {
    flex: 1;
    border: 1px solid #ddd;
    border-radius: 20px;
    padding: 8px 14px;
    font-size: 13.5px;
    outline: none;
    font-family: inherit;
    transition: border-color 0.2s;
}
#tg-chatbot-window .tg-chat-input:focus {
    border-color: #3498db;
}
#tg-chatbot-window .tg-chat-send {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: linear-gradient(135deg, #3498db, #2980b9);
    border: none;
    color: #fff;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    transition: transform 0.2s;
}
#tg-chatbot-window .tg-chat-send:hover {
    transform: scale(1.1);
}
#tg-chatbot-window .tg-chat-send svg {
    width: 18px;
    height: 18px;
    fill: #fff;
}

/* ===== Dark Mode ===== */
body.dark-mode #tg-chatbot-window {
    background: #1a1a2e;
}
body.dark-mode #tg-chatbot-window .tg-chat-messages {
    background: #1a1a2e;
}
body.dark-mode .tg-chat-msg.tg-bot {
    background: #2d2d40;
    color: #e0e0e0;
}
body.dark-mode #tg-chatbot-window .tg-chat-input-area {
    background: #16213e;
    border-top-color: #2d2d40;
}
body.dark-mode #tg-chatbot-window .tg-chat-input {
    background: #2d2d40;
    border-color: #3a3a50;
    color: #e0e0e0;
}
body.dark-mode #tg-chatbot-window .tg-chat-messages::-webkit-scrollbar-thumb {
    background: #555;
}
body.dark-mode .tg-chat-buttons button {
    background: #2d2d40;
    color: #5dade2;
    border-color: #3a3a50;
}
body.dark-mode .tg-chat-buttons button:hover {
    background: #3a3a50;
}
body.dark-mode .tg-chat-links a {
    color: #5dade2;
}
body.dark-mode .tg-chat-contact-form input,
body.dark-mode .tg-chat-contact-form textarea {
    background: #2d2d40;
    border-color: #3a3a50;
    color: #e0e0e0;
}

/* ===== Mobile ===== */
@media (max-width: 480px) {
    #tg-chatbot-toggle {
        display: none !important;
    }

    #tg-chatbot-window {
        bottom: 0 !important;
        right: 0 !important;
        left: 0 !important;
        width: 100% !important;
        height: 100% !important;
        border-radius: 0 !important;
    }
}
</style>

<!-- Chatbot HTML -->
<button id="tg-chatbot-toggle" class="tg-pulse" aria-label="챗봇 열기" title="챗봇 열기">
    <span style="pointer-events:none;">💬</span>
    <span class="tg-chat-badge" id="tg-chat-badge">1</span>
</button>

<div id="tg-chatbot-window">
    <div class="tg-chat-header">
        <span class="tg-chat-header-title">날꿀닷컴 도구 안내</span>
        <button class="tg-chat-close" aria-label="닫기">&times;</button>
    </div>
    <div class="tg-chat-messages" id="tg-chat-messages"></div>
    <div class="tg-chat-input-area">
        <input type="text" class="tg-chat-input" id="tg-chat-input" placeholder="메시지를 입력하세요..." autocomplete="off" />
        <button class="tg-chat-send" id="tg-chat-send" aria-label="전송">
            <svg viewBox="0 0 24 24"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>
        </button>
    </div>
</div>

<!-- Chatbot JS -->
<script>
(function(){
    'use strict';

    /* ===== Configuration ===== */
    var AJAX_URL = <?php echo json_encode($ajax_url); ?>;
    var NONCE    = <?php echo json_encode($nonce); ?>;

    /* ===== Knowledge Base ===== */
    var knowledgeBase = {
        services: {
            keywords: ["서비스", "뭐 있", "할 수 있", "기능", "도구"],
            response: "날꿀닷컴은 공공데이터 기반 무료 생활 도구를 제공합니다.\n\n- 투자·사업: 주식 분석, 사업자등록 상태, 기업개요\n- 부동산: 서울 아파트 실거래가, 전월세 실거래가\n- 생활 데이터: 미세먼지, 병원, 약국\n\n현재 지원 범위와 데이터 기준은 각 도구 페이지에서 확인할 수 있습니다. 전체 목록은 /sitemap-page/ 에서 확인해 주세요.",
            buttons: [
                {text: "정보조회", action: "정보조회"},
                {text: "부동산", action: "부동산"},
                {text: "금융 도구", action: "금융"}
            ]
        },
        finance: {
            keywords: ["금융", "투자", "주식", "증시", "연봉", "대출", "이자", "실수령액"],
            response: "투자·사업 확인에 가까운 핵심 도구입니다.\n\n- 주식 분석 대시보드 → /stock-analysis/\n- 사업자등록 상태조회 → /biz-check/\n- 기업정보 조회 → /company-info/\n\n투자와 거래 판단은 참고용으로만 활용하고, 중요한 결정 전에는 공식 자료와 전문가 확인을 함께 이용해 주세요.",
            links: [
                {text: "주식 분석", url: "/stock-analysis/"},
                {text: "사업자 조회", url: "/biz-check/"},
                {text: "기업정보", url: "/company-info/"}
            ]
        },
        realestate: {
            keywords: ["부동산", "아파트", "실거래", "실거래가", "전월세", "전세", "월세", "매매", "집값"],
            response: "부동산 데이터 도구입니다.\n\n- 서울 아파트 실거래가 조회 → /real-estate/\n- 서울 아파트 전월세 실거래가 조회 → /rent-price/\n\n실거래가는 신고 자료 기준이라 최근 거래가 늦게 반영되거나 이후 정정될 수 있습니다.",
            links: [
                {text: "아파트 실거래가", url: "/real-estate/"},
                {text: "전월세 실거래가", url: "/rent-price/"}
            ]
        },
        calculator: {
            keywords: ["계산기", "계산", "연봉", "대출", "퇴직금", "환율", "연차"],
            response: "현재는 출처와 지원 범위를 명확히 확인할 수 있는 공공데이터 조회 도구를 중심으로 안내하고 있습니다.\n\n- 서울 아파트 실거래가 → /real-estate/\n- 서울 아파트 전월세 실거래가 → /rent-price/\n- 사업자등록 상태조회 → /biz-check/\n\n계산 결과가 중요한 결정에 쓰이는 경우에는 공식 기관 자료도 함께 확인해 주세요.",
            links: [
                {text: "아파트 실거래가", url: "/real-estate/"},
                {text: "전월세", url: "/rent-price/"},
                {text: "사업자 조회", url: "/biz-check/"}
            ]
        },
        info: {
            keywords: ["정보조회", "미세먼지", "대기질", "약국", "병원", "기업", "사업자", "의약품", "안전", "공휴일", "주소"],
            response: "생활 데이터 조회 도구입니다.\n\n- 미세먼지 실시간 조회 → /air-quality/\n- 병원 찾기 → /hospital/\n- 약국 찾기 → /pharmacy/\n- 사업자등록 상태조회 → /biz-check/\n- 기업개요 조회 → /company-info/\n\n지역·기관별 지원 범위와 갱신 주기는 각 페이지 안내를 확인해 주세요.",
            links: [
                {text: "미세먼지", url: "/air-quality/"},
                {text: "병원 찾기", url: "/hospital/"},
                {text: "사업자 조회", url: "/biz-check/"}
            ]
        },
        auth: {
            keywords: ["회원가입", "가입", "로그인", "비밀번호 찾기", "계정", "프로필"],
            response: "현재 날꿀닷컴의 핵심 공공데이터 도구는 대부분 비회원으로 사용할 수 있습니다.\n\n로그인·회원 기능이 필요하지 않은 조회는 바로 이용할 수 있으며, 계정이나 개인정보 관련 문의는 /contact/ 를 이용해 주세요."
        },
        blog: {
            keywords: ["블로그 보기", "블로그 가기", "블로그 주소", "포스트 목록", "전체 글 목록"],
            response: "현재는 공공데이터 도구와 실제 구축 경험을 설명하는 글을 중심으로 정리하고 있습니다.\n\n주요 도구는 /sitemap-page/ 에서 먼저 확인해 주세요.",
            links: [{text: "도구 모음", url: "/sitemap-page/"}]
        },
        greeting: {
            keywords: ["안녕", "하이", "hello", "hi", "반가", "처음"],
            response: "안녕하세요. 날꿀닷컴은 공공데이터 기반 무료 생활 도구 사이트입니다.\n\n주식 분석, 부동산 실거래가, 미세먼지, 병원·약국, 사업자등록 상태조회 같은 도구를 안내해드릴 수 있습니다."
        },
        thanks: {
            keywords: ["감사", "고마", "땡큐", "thank"],
            response: "도움이 되었다니 다행입니다. 다른 도구나 데이터 출처가 궁금하면 언제든 물어보세요."
        },
        contact: {
            keywords: ["문의", "연락", "이메일", "메일", "상담", "담당자"],
            response: "문의는 /contact/ 페이지 또는 이메일 admin@nalkkul.com 으로 보내주세요.\n\n도구 오류, 데이터 출처, 개선 제안도 함께 받고 있습니다.",
            showContactForm: true
        },
        about: {
            keywords: ["사이트", "소개", "누가 만들", "뭐하는", "어떤"],
            response: "날꿀닷컴은 공공데이터 기반 무료 생활 도구 사이트입니다.\n\n정부·공공기관 데이터와 실생활 계산 로직을 활용해 주식, 부동산, 대기질, 병원·약국, 사업자 확인 같은 정보를 쉽게 확인할 수 있도록 운영합니다.\n\n전체 도구: /sitemap-page/"
        },
        help: {
            keywords: ["도움", "도와", "help", "모르겠", "어떻게", "사용법"],
            response: "이렇게 물어보시면 됩니다.\n\n- \"아파트 실거래가 보고 싶어요\"\n- \"미세먼지 확인\"\n- \"병원 찾기\"\n- \"사업자등록 상태조회\"\n- \"주식 분석 대시보드\"\n- \"대출 계산기\"\n\n아래 버튼으로도 바로 이동할 수 있습니다.",
            buttons: [
                {text: "정보조회", action: "정보조회"},
                {text: "부동산", action: "부동산"},
                {text: "금융 도구", action: "금융"},
                {text: "문의하기", action: "문의"}
            ]
        }
    };

    /* ===== DOM references ===== */
    var toggleBtn   = document.getElementById('tg-chatbot-toggle');
    var chatWindow  = document.getElementById('tg-chatbot-window');
    var closeBtn    = chatWindow.querySelector('.tg-chat-close');
    var messagesEl  = document.getElementById('tg-chat-messages');
    var inputEl     = document.getElementById('tg-chat-input');
    var sendBtn     = document.getElementById('tg-chat-send');
    var badge       = document.getElementById('tg-chat-badge');

    var chatOpen    = false;
    var hasOpened   = false;
    var STORAGE_KEY = 'tg_chatbot_history';

    /* ===== Greeting message ===== */
    var GREETING = "안녕하세요. 날꿀닷컴 도우미입니다.\n공공데이터 기반 무료 생활 도구를 안내해드립니다.";
    var GREETING_BUTTONS = [
        {text: "정보조회", action: "정보조회"},
        {text: "부동산", action: "부동산"},
        {text: "금융 도구", action: "금융"},
        {text: "도움말", action: "도움"}
    ];

    var AI_ENGINE = <?php echo json_encode($ai_engine); ?>;
    var aiHistory = []; // conversation history for AI

    /* ===== Matching logic ===== */
    function findResponse(userMessage) {
        var msg = userMessage.toLowerCase().trim();

        // 검색/추천 의도가 있으면 AI로 바로 보냄 (규칙 기반 스킵)
        var searchIntents = ["검색", "찾아", "추천", "관련 글", "관련된", "최근 글", "최신 글", "올라온 글", "업데이트", "뭐 있어", "볼만한", "읽을만한"];
        for (var si = 0; si < searchIntents.length; si++) {
            if (msg.indexOf(searchIntents[si]) !== -1 && AI_ENGINE) {
                return null; // AI로 전달
            }
        }

        for (var key in knowledgeBase) {
            if (!knowledgeBase.hasOwnProperty(key)) continue;
            var data = knowledgeBase[key];
            for (var i = 0; i < data.keywords.length; i++) {
                if (msg.indexOf(data.keywords[i].toLowerCase()) !== -1) {
                    return data;
                }
            }
        }

        // No match → return null to trigger AI
        if (AI_ENGINE) return null;

        // No AI engine → static fallback
        return {
            response: "정확히 이해하지 못했습니다.\n\n다음 중 필요한 도구를 선택해 주세요.",
            buttons: [
                {text: "정보조회", action: "정보조회"},
                {text: "부동산", action: "부동산"},
                {text: "금융 도구", action: "금융"},
                {text: "문의하기", action: "문의"}
            ]
        };
    }

    /* ===== Render helpers ===== */
    function escapeHtml(text) {
        var d = document.createElement('div');
        d.textContent = text;
        return d.innerHTML;
    }

    function addMessage(text, type, extras) {
        extras = extras || {};
        var wrapper = document.createElement('div');

        // Message bubble
        var bubble = document.createElement('div');
        bubble.className = 'tg-chat-msg ' + (type === 'bot' ? 'tg-bot' : 'tg-user');
        var safeText = escapeHtml(text).replace(/\n/g, '<br>');
        // URL 자동 링크 변환: /path/ 형태와 https:// 형태
        safeText = safeText.replace(/(?:https?:\/\/[^\s<]+)/g, function(url) {
            return '<a href="' + url + '" style="color:#3498db;text-decoration:underline;">' + url + '</a>';
        });
        safeText = safeText.replace(/(?:^|[\s→])(\/[a-zA-Z0-9_-]+\/)/g, function(match, path) {
            return match.replace(path, '<a href="' + path + '" style="color:#3498db;text-decoration:underline;">' + path + '</a>');
        });
        bubble.innerHTML = safeText;
        wrapper.appendChild(bubble);

        // Buttons
        if (extras.buttons && extras.buttons.length) {
            var btnWrap = document.createElement('div');
            btnWrap.className = 'tg-chat-buttons';
            extras.buttons.forEach(function(b) {
                var btn = document.createElement('button');
                btn.textContent = b.text;
                btn.addEventListener('click', function() {
                    handleUserInput(b.action);
                });
                btnWrap.appendChild(btn);
            });
            wrapper.appendChild(btnWrap);
        }

        // Links
        if (extras.links && extras.links.length) {
            var linkWrap = document.createElement('div');
            linkWrap.className = 'tg-chat-links';
            extras.links.forEach(function(l) {
                var a = document.createElement('a');
                a.href = l.url;
                a.textContent = l.text;
                a.target = '_self';
                linkWrap.appendChild(a);
            });
            wrapper.appendChild(linkWrap);
        }

        // Contact form
        if (extras.showContactForm) {
            var form = document.createElement('div');
            form.className = 'tg-chat-contact-form';
            form.innerHTML =
                '<input type="text" placeholder="이름" class="tg-cf-name" />' +
                '<input type="email" placeholder="이메일" class="tg-cf-email" />' +
                '<textarea placeholder="문의 내용을 입력하세요..." class="tg-cf-msg"></textarea>' +
                '<button class="tg-cf-submit">📧 문의 보내기</button>';
            form.querySelector('.tg-cf-submit').addEventListener('click', function() {
                submitContactForm(form);
            });
            wrapper.appendChild(form);
        }

        messagesEl.appendChild(wrapper);
        scrollToBottom();
        saveHistory();
    }

    function showTyping() {
        var el = document.createElement('div');
        el.className = 'tg-typing';
        el.id = 'tg-typing-indicator';
        el.innerHTML = '<span></span><span></span><span></span>';
        messagesEl.appendChild(el);
        scrollToBottom();
        return el;
    }

    function removeTyping() {
        var t = document.getElementById('tg-typing-indicator');
        if (t) t.remove();
    }

    function scrollToBottom() {
        messagesEl.scrollTop = messagesEl.scrollHeight;
    }

    /* ===== Handle user input ===== */
    function handleUserInput(text) {
        if (!text || !text.trim()) return;
        text = text.trim();

        // Show user message
        addMessage(text, 'user');

        // Try rule-based first
        var result = findResponse(text);

        if (result !== null) {
            // Rule-based match found — log it
            var logFd = new FormData();
            logFd.append('action', 'nalkkul_chatbot_log');
            logFd.append('nonce', NONCE);
            logFd.append('question', text);
            logFd.append('answer', result.response.substring(0, 200));
            fetch(AJAX_URL, {method: 'POST', body: logFd});

            var typing = showTyping();
            setTimeout(function() {
                removeTyping();
                addMessage(result.response, 'bot', {
                    buttons: result.buttons,
                    links: result.links,
                    showContactForm: result.showContactForm
                });
            }, 400 + Math.random() * 400);
        } else {
            // No match → call AI
            callAI(text);
        }
    }

    function callAI(text) {
        var typing = showTyping();
        var startTime = Date.now();

        // Add to history
        aiHistory.push({role: 'user', content: text});

        var fd = new FormData();
        fd.append('action', 'nalkkul_chatbot_ai');
        fd.append('nonce', NONCE);
        fd.append('message', text);
        fd.append('history', JSON.stringify(aiHistory.slice(-6)));

        var controller = new AbortController();
        var timeoutId = setTimeout(function() { controller.abort(); }, 120000);

        fetch(AJAX_URL, {method: 'POST', body: fd, signal: controller.signal})
        .then(function(r) { clearTimeout(timeoutId); return r.json(); })
        .then(function(res) {
            removeTyping();
            var elapsed = ((Date.now() - startTime) / 1000).toFixed(1);
            if (res.success && res.data.reply) {
                var reply = res.data.reply + "\n\n⏱️ " + elapsed + "초";
                aiHistory.push({role: 'assistant', content: res.data.reply});
                addMessage(reply, 'bot');
            } else {
                var errMsg = (res.data && res.data.message) ? res.data.message : 'AI 응답을 받지 못했습니다.';
                addMessage(errMsg + "\n\n다음 중 선택해보세요:", 'bot', {
                    buttons: [
                        {text: "📊 정보조회", action: "정보조회"},
                        {text: "🧮 계산기", action: "계산기"},
                        {text: "📧 문의하기", action: "문의"}
                    ]
                });
            }
        })
        .catch(function() {
            removeTyping();
            addMessage("네트워크 오류가 발생했습니다. 😅 잠시 후 다시 시도해주세요.", 'bot');
        });
    }

    /* ===== Contact form AJAX ===== */
    function submitContactForm(formEl) {
        var nameEl  = formEl.querySelector('.tg-cf-name');
        var emailEl = formEl.querySelector('.tg-cf-email');
        var msgEl   = formEl.querySelector('.tg-cf-msg');
        var btn     = formEl.querySelector('.tg-cf-submit');

        var name  = nameEl.value.trim();
        var email = emailEl.value.trim();
        var msg   = msgEl.value.trim();

        if (!name || !email || !msg) {
            addMessage("모든 항목을 입력해주세요! 📝", 'bot');
            return;
        }

        btn.disabled = true;
        btn.textContent = '전송 중...';

        var formData = new FormData();
        formData.append('action', 'nalkkul_chatbot_contact');
        formData.append('nonce', NONCE);
        formData.append('name', name);
        formData.append('email', email);
        formData.append('message', msg);

        fetch(AJAX_URL, {
            method: 'POST',
            body: formData
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.success) {
                addMessage("문의가 접수되었습니다! 빠른 시일 내에 답변 드리겠습니다. 📬", 'bot');
                nameEl.value = '';
                emailEl.value = '';
                msgEl.value = '';
            } else {
                addMessage(data.data && data.data.message ? data.data.message : "전송에 실패했습니다. 😢", 'bot');
            }
            btn.disabled = false;
            btn.textContent = '📧 문의 보내기';
        })
        .catch(function() {
            addMessage("네트워크 오류가 발생했습니다. 잠시 후 다시 시도해주세요.", 'bot');
            btn.disabled = false;
            btn.textContent = '📧 문의 보내기';
        });
    }

    /* ===== Chat history (sessionStorage) ===== */
    function saveHistory() {
        try {
            var msgs = [];
            var children = messagesEl.children;
            for (var i = 0; i < children.length; i++) {
                var el = children[i];
                var bubble = el.querySelector('.tg-chat-msg');
                if (!bubble) continue;
                var type = bubble.classList.contains('tg-user') ? 'user' : 'bot';
                // Store raw text (without HTML)
                var text = bubble.textContent;
                msgs.push({type: type, text: text});
            }
            sessionStorage.setItem(STORAGE_KEY, JSON.stringify(msgs));
        } catch(e) {}
    }

    function restoreHistory() {
        try {
            var stored = sessionStorage.getItem(STORAGE_KEY);
            if (!stored) return false;
            var msgs = JSON.parse(stored);
            if (!msgs || !msgs.length) return false;
            msgs.forEach(function(m) {
                // Restore basic messages without extras (buttons/links/forms won't persist)
                var bubble = document.createElement('div');
                bubble.className = 'tg-chat-msg ' + (m.type === 'user' ? 'tg-user' : 'tg-bot');
                bubble.innerHTML = escapeHtml(m.text).replace(/\n/g, '<br>');
                var wrapper = document.createElement('div');
                wrapper.appendChild(bubble);
                messagesEl.appendChild(wrapper);
            });
            scrollToBottom();
            return true;
        } catch(e) {
            return false;
        }
    }

    /* ===== Show greeting ===== */
    function showGreeting() {
        addMessage(GREETING, 'bot', { buttons: GREETING_BUTTONS });
    }

    /* ===== Toggle chat ===== */
    function openChat() {
        chatOpen = true;
        chatWindow.style.display = 'flex';
        // Trigger reflow for transition
        chatWindow.offsetHeight;
        chatWindow.classList.add('tg-open');
        toggleBtn.classList.remove('tg-pulse');

        // Hide badge
        if (badge) badge.style.display = 'none';

        if (!hasOpened) {
            hasOpened = true;
            var restored = restoreHistory();
            if (!restored) {
                showGreeting();
            }
        }

        setTimeout(function() { inputEl.focus(); }, 300);
    }

    function closeChat() {
        chatOpen = false;
        chatWindow.classList.remove('tg-open');
        // Wait for transition to complete
        setTimeout(function() {
            if (!chatOpen) chatWindow.style.display = 'none';
        }, 300);
    }

    /* ===== Event listeners ===== */
    toggleBtn.addEventListener('click', function() {
        if (chatOpen) {
            closeChat();
        } else {
            openChat();
        }
    });

    closeBtn.addEventListener('click', function() {
        closeChat();
    });

    sendBtn.addEventListener('click', function() {
        var val = inputEl.value;
        inputEl.value = '';
        handleUserInput(val);
        inputEl.focus();
    });

    inputEl.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            var val = inputEl.value;
            inputEl.value = '';
            handleUserInput(val);
        }
    });

    // Close on Escape
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && chatOpen) {
            closeChat();
        }
    });

    // Hide badge after first visit flag
    try {
        if (sessionStorage.getItem('tg_chatbot_visited')) {
            if (badge) badge.style.display = 'none';
        } else {
            sessionStorage.setItem('tg_chatbot_visited', '1');
        }
    } catch(e) {}

})();
</script>
    <?php
}
