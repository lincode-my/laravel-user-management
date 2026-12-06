# laravel-user-management · Claude 工作说明

Laravel 用户管理后台（用户、角色、权限、活动日志、公司设置），PHP 8.5，Laravel 后端提供 `/api/*` JSON API，前端是 Vue SPA（Vite）；测试用 SQLite，`docker-compose.yml` 的运行环境是 nginx + php + PostgreSQL。

- `app/Http/Controllers`、`Requests`、`Resources`、`Middleware`：API 的控制器、验证、输出格式、权限中间件
- `app/Models`、`app/*Status.php`、`app/SettingSection.php`：Eloquent 模型和 enum
- `routes/web.php`：所有 `/api/*` 路由，其余路径交给 Vue SPA（`resources/views/app.blade.php`）
- `resources/js`：Vue 前端（pages、components、router、store）
- `database/migrations`、`factories`、`seeders`：资料表、测试资料、预设角色权限和设置
- `tests/Feature`：功能测试（PHPUnit）
- `docker/`、`docker-compose.yml`：nginx、php 镜像和 PostgreSQL（端口以 compose 文件为准）

**功能地图：`docs/features/INDEX.md`，动手前先读相关功能文件。**

## 每个 request 的流程

1. **问清楚**：有任何疑问都要问，一次只问一条，问到没有 open question 才开工。不要假设 LC 会照规则讲话；需求偏离或范围太大就先问。
2. **Spec**：复制 `docs/specs/_TEMPLATE.md` 为 `docs/specs/NNN-<名>.md`，状态「进行中」。每完成一步就更新；卡住改「卡住」并写原因。Spec 决定 request 是做完还是卡着。
3. **先写测试**：改代码前先写 test case（放 `tests/Feature`，用 `php artisan make:test --phpunit <名>` 建立，不需要登记列表），单独 commit。只改 UI / 文案 / 样式 / 排版不用写测试。
4. **小 commit**：一个 commit 只做一件事、改动尽量小；message 用简短英文；在 `<type>/<名>` branch 上 commit，不直接 commit 到 `main`。
5. **跑测试**：`php artisan test --compact` + `vendor/bin/pint --dirty --format agent`（有改 PHP 才跑 pint），不过就改到过。
6. **通知**：在对话里回报做了什么、测试结果、commit 列表；spec 改「待验收」。测试通过后开 PR 到 `main`，不自己 merge。
7. **验收**：LC 验收通过，spec 改「已关闭」。（没有部署步骤。）
8. **更新文件**：改 `docs/features/` 受影响的档案（和 `INDEX.md`），写上 spec 编号，commit。做完这步才算结束。

## 限制

- 不读、不印 key、`.env`、secrets。
- 不打 `.tgz` 备份，回滚用 git。
- 不删用户档案，除非 LC 明说。
- 不经批准不改 composer / npm 依赖（`composer.*`、`package*.json`）。
- 不碰 `database/database.sqlite` 的数据。
- 不新增 base 目录，沿用现有目录结构。
- 新增 model 时一并建立 factory 和 seeder；新档案照旁边档案的写法和命名。
