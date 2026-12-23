FROM alpine:3.22
RUN apk add --no-cache curl php84 php84-ctype php84-curl php84-dom php84-fileinfo php84-iconv \
    php84-mbstring php84-openssl php84-pdo_mysql php84-pdo_pgsql php84-phar php84-session \
    php84-simplexml php84-tokenizer php84-xml php84-xmlwriter && ln -sf /usr/bin/php84 /usr/local/bin/php
WORKDIR /srv/erp
RUN mkdir -p bootstrap/cache storage/framework/cache storage/framework/views storage/framework/sessions storage/logs
RUN chown -R nobody:nobody /srv/erp
USER nobody
CMD ["sleep", "infinity"]
