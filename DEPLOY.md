# XSS Platform Docker部署指南

## 快速开始

### 1. 克隆项目
```bash
git clone <项目地址>
cd xss_platform
```

### 2. 使用Docker Compose启动
```bash
docker-compose up -d
```

### 3. 访问应用
- 主应用: http://localhost:8080
- 数据库管理: http://localhost:8081 (用户名: xss, 密码: 12345678)

### 4. 初始化数据库
数据库会在首次启动时自动初始化，包含：
- 数据库: xss_platform
- 管理员账户: admin / admin123

## 服务说明

| 服务 | 端口 | 描述 |
|------|------|------|
| Web应用 | 8080 | XSS Platform主应用 |
| MySQL | 3306 | 数据库服务 |
| phpMyAdmin | 8081 | 数据库管理工具 |

## 环境变量

可以在 `docker-compose.yml` 中修改以下环境变量：

- `DB_HOST`: 数据库主机名 (默认: db)
- `DB_PORT`: 数据库端口 (默认: 3306)
- `DB_USER`: 数据库用户名 (默认: xss)
- `DB_PASS`: 数据库密码 (默认: 12345678)
- `DB_NAME`: 数据库名称 (默认: xss_platform)

## 数据持久化

- 数据库数据: 存储在 `db_data` volume中
- 上传文件: 映射到本地 `./uploads` 目录
- 日志文件: 映射到本地 `./logs` 目录

## 常用命令

```bash
# 启动服务
docker-compose up -d

# 停止服务
docker-compose down

# 查看日志
docker-compose logs -f

# 重建镜像
docker-compose build --no-cache

# 进入容器
docker-compose exec web bash

# 查看数据库
docker-compose exec db mysql -u xss -p
```

## 故障排除

### 端口冲突
如果端口8080已被占用，修改 `docker-compose.yml` 中的端口映射：
```yaml
ports:
  - "8082:80"  # 改为其他端口
```

### 权限问题
如果遇到文件权限问题，执行：
```bash
sudo chown -R 1000:1000 uploads logs
```

### 数据库连接失败
确保所有服务都已启动：
```bash
docker-compose ps
docker-compose logs db
```

## 生产环境部署

生产环境建议：
1. 修改默认密码
2. 使用HTTPS
3. 配置反向代理 (如Nginx)
4. 定期备份数据库
5. 设置防火墙规则

## 备份与恢复

### 备份数据库
```bash
docker-compose exec db mysqldump -u xss -p12345678 xss_platform > backup.sql
```

### 恢复数据库
```bash
docker-compose exec -T db mysql -u xss -p12345678 xss_platform < backup.sql
```