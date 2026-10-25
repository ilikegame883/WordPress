<?php
/** Scoped additions to the backed-up privacy body; not a legal compliance certification. */
return static function($original){
    $anchor="<h2>3. 외부 서비스와 정보 처리</h2>\n<!-- /wp:heading -->";
    if(substr_count($original,$anchor)!==1){throw new RuntimeException('Privacy anchor changed');}
    $notice=<<<'HTML'


<!-- wp:paragraph -->
<p><strong>QR 이미지 생성</strong>: 외부 전송 안내를 확인하고 생성 버튼을 누르면 입력 내용 전체·색상·크기가 HTTPS 요청 URL에 담겨 브라우저에서 goQR.me의 <code>api.qrserver.com</code>(Foundata GmbH, 독일)으로 직접 전달됩니다. 제공자는 IP 등 접속 정보를 받을 수 있습니다. 타이핑·설정 변경·이전 기록 선택만으로는 생성 요청하지 않으며 요청의 Referer는 보내지 않도록 설정합니다. 생성 시작 후 이미 전달된 입력을 회수할 수 없습니다. 비밀번호·인증 토큰·개인정보·비공개 주소는 입력하지 마세요. 제공자 측 처리는 <a href="https://goqr.me/privacy-safety-security/" target="_blank" rel="noopener noreferrer">제공자의 안내</a>를 확인하세요. 제공자의 실제 보관·운영을 날꿀닷컴이 보증하지 않습니다.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><strong>QR 이전 탭 기록</strong>: 새 버전은 QR 입력·이미지 URL을 저장하지 않습니다. 이전 버전이 이 탭의 sessionStorage에 저장한 최대10개 텍스트·이미지 URL(<code>tg_qr_history</code>)은 자동 삭제하지 않고 텍스트만 불러옵니다. 외부 썸네일은 자동 요청하지 않습니다. ‘이 탭의 이전 QR 기록 지우기’로 해당 키만 삭제할 수 있으며 서버·제공자 기록·브라우저 캐시·다른 탭 기록에는 영향이 없습니다. 탭을 닫으면 보통 사라지지만 브라우저 세션 복원 시 남을 수 있습니다.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><strong>비밀번호 생성</strong>: 생성 코드에는 결과를 서버로 전송하거나 쿠키·브라우저 저장소에 기록하는 기능이 없습니다. 결과는 현재 화면에 표시되며 복사를 누르면 클립보드에도 들어갑니다. 화면·클립보드 기록·확장 프로그램·공용 기기를 통한 노출까지 방지하지는 않습니다. 사이트의 일반 쿠키·방문 통계 처리는 별개입니다.</p>
<!-- /wp:paragraph -->
HTML;
    $body=str_replace($anchor,$anchor.$notice,$original);
    return $body."\n\n<!-- wp:paragraph -->\n<p><strong>2026년 10월 25일</strong> QR 생성의 외부 전달 경로·이전 탭 기록 처리와 비밀번호 생성의 화면·클립보드 처리 안내를 추가했습니다.</p>\n<!-- /wp:paragraph -->\n";
};
