FROM alpine:3.21

RUN apk add --no-cache \
    bash \
    mariadb-client \
    rsync \
    tar \
    gzip \
    tzdata \
    coreutils \
    findutils

COPY backup-script.sh /usr/local/bin/backup-script.sh

RUN chmod 0750 /usr/local/bin/backup-script.sh

CMD sh -ec 'printf "%s\n" "$${BACKUP_CRON:-0 2 * * *} bash /usr/local/bin/backup-script.sh >> /proc/1/fd/1 2>> /proc/1/fd/2" > /etc/crontabs/root && crond -f -l 8'
