FROM php:8.1-apache

# 设置南京大学镜像源
RUN rm -rf /etc/apt/sources.list.d/* && \
    echo "deb https://mirror.nju.edu.cn/debian bookworm main contrib non-free" > /etc/apt/sources.list && \
    echo "deb https://mirror.nju.edu.cn/debian bookworm-updates main contrib non-free" >> /etc/apt/sources.list && \
    echo "deb https://mirror.nju.edu.cn/debian bookworm-backports main contrib non-free" >> /etc/apt/sources.list && \
    echo "deb https://mirror.nju.edu.cn/debian-security bookworm-security main contrib non-free" >> /etc/apt/sources.list && \
    rm -rf /etc/apt/apt.conf.d/99nju-mirror

# 清理并更新源
RUN apt-get clean && rm -rf /var/lib/apt/lists/* && apt-get update -y && apt-cache policy

# 安装系统依赖和PHP扩展
RUN apt-get install -y --no-install-recommends \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libzip-dev \
    unzip \
    git \
    curl \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) gd pdo pdo_mysql zip mysqli \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# 启用Apache重写模块
RUN a2enmod rewrite

# 设置工作目录
WORKDIR /var/www/html

# 复制项目文件
COPY . /var/www/html/

# 设置文件权限
RUN mkdir -p /var/www/html/uploads /var/www/html/logs \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 775 /var/www/html/uploads \
    && chmod -R 775 /var/www/html/logs

# 创建配置文件
RUN cp config/config.php config/config.php.bak

# 暴露端口
EXPOSE 80

# 启动Apache
CMD ["apache2-foreground"]