<?php
/**
 * Plugin Name: Nalkkul Homepage Sections Shortcode
 * Description: Product-focused fallback homepage layout for nalkkul.com.
 * Version: 2.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_shortcode( 'nalkkul_homepage', 'nalkkul_homepage_render' );

function nalkkul_homepage_render() {
	$tools = array(
		array( '🌫️', '전국 미세먼지 측정소 비교', '평균·범위·누락률·CSV 확인', '/air-quality/', true ),
		array( '🏢', '서울 아파트 매매', '25개 자치구 실거래 조회', '/real-estate/', false ),
		array( '🔑', '서울 아파트 전월세', '보증금·월세 신고 거래 조회', '/rent-price/', false ),
		array( '🏥', '병원 찾기', '지역·진료과목 기본정보 검색', '/hospital/', false ),
		array( '💊', '약국 찾기', '지역별 약국 기본정보 검색', '/pharmacy/', false ),
		array( '✅', '사업자 상태조회', '국세청 상태정보 확인', '/biz-check/', false ),
	);

	ob_start();
	?>
	<style>
	.nalkkul-home-fallback{max-width:1080px;margin:0 auto;padding:48px 20px;color:#1e293b}
	.nalkkul-home-fallback h1{font-size:clamp(2rem,5vw,3.2rem);line-height:1.2;margin:0 0 18px}
	.nalkkul-home-fallback .lead{font-size:1.1rem;line-height:1.8;max-width:780px}
	.nalkkul-home-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:16px;margin:32px 0}
	.nalkkul-home-card{display:block;border:1px solid #cbd5e1;border-radius:14px;padding:20px;color:#1e293b;text-decoration:none;background:#fff}
	.nalkkul-home-card.featured{grid-column:1/-1;background:#eff6ff;border-color:#93c5fd}
	.nalkkul-home-card:hover,.nalkkul-home-card:focus-visible{border-color:#2563eb;box-shadow:0 8px 24px rgba(15,23,42,.08)}
	.nalkkul-home-icon{font-size:1.8rem}
	.nalkkul-home-title{display:block;font-weight:700;font-size:1.05rem;margin:8px 0 4px}
	.nalkkul-home-desc{display:block;color:#475569}
	</style>
	<div class="nalkkul-home-fallback">
		<h1>공공데이터를 직접 비교하는 무료 생활 도구</h1>
		<p class="lead">날꿀닷컴은 측정소·거래·기관 데이터를 검색하고 비교하는 도구를 직접 운영합니다. 결과만 보여주지 않고 출처, 유효 데이터 수, 지원 범위와 알려진 한계를 함께 밝힙니다.</p>
		<div class="nalkkul-home-grid">
			<?php foreach ( $tools as $tool ) : ?>
				<a class="nalkkul-home-card<?php echo $tool[4] ? ' featured' : ''; ?>" href="<?php echo esc_url( home_url( $tool[3] ) ); ?>">
					<span class="nalkkul-home-icon" aria-hidden="true"><?php echo esc_html( $tool[0] ); ?></span>
					<span class="nalkkul-home-title"><?php echo esc_html( $tool[1] ); ?></span>
					<span class="nalkkul-home-desc"><?php echo esc_html( $tool[2] ); ?></span>
				</a>
			<?php endforeach; ?>
		</div>
		<p><a href="<?php echo esc_url( home_url( '/sitemap-page/' ) ); ?>">전체 도구와 지원 범위</a> · <a href="<?php echo esc_url( home_url( '/about/' ) ); ?>">운영·검증 원칙</a> · <a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>">오류 제보</a></p>
	</div>
	<?php
	return ob_get_clean();
}
