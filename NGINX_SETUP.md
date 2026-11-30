server {
    listen 80;
    server_name pickfeed.kr www.pickfeed.kr; # 실제 사용할 도메인으로 변경

    root /var/www/pickfeed;
    index index.php;

    charset utf-8;

    # 1. 파일 업로드 최대 용량 설정 (썸네일 이미지 최대 5MB 기준 여유 있게 10M 설정)
    client_max_body_size 10M;

    # 2. 보안: config, views 디렉토리 및 숨김 파일(.git, .env 등) 외부 직접 접근 차단
    location ~ ^/(config|views)/ {
        deny all;
        return 404;
    }

    location ~ /\. {
        deny all;
        return 404;
    }

    # 3. 보안: uploads 폴더 내부에서 PHP 스크립트 실행 원천 차단
    location ^~ /uploads/ {
        location ~ \.php$ {
            deny all;
            return 404;
        }
        expires 30d;
        add_header Cache-Control "public, no-transform";
        access_log off;
    }

    # 4. 클릭 트래킹 단축 URL 라우팅 (/go/12 -> /go.php?id=12)
    location ~ ^/go/([0-9]+)$ {
        try_files $uri /go.php?id=$1&$args;
    }

    # 5. 깔끔한 채널 URL 라우팅 (/special, /hotdeal, /gift -> /index.php)
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # 6. PHP 8.2 FPM 연동
    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    # 7. 일반 정적 리소스 브라우저 캐싱 최적화
    location ~* \.(jpg|jpeg|png|gif|ico|css|js|webp|svg)$ {
        expires 7d;
        add_header Cache-Control "public, no-transform";
        access_log off;
    }
}