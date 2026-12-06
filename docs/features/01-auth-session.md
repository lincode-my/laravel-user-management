# 01 · 登录与会话

> 最后更新：2026-12-06 · 来源：初版（对照代码整理）· SPEC-000

## 做什么
- 用户名或邮箱 + 密码登录，建立 session；可勾选 remember；登出会让 session 失效并换新的 CSRF token。
- 只有状态为 Active 的账号能登录；其他状态会回传「Your account is <状态>」。
- 登录成功更新 `last_login_at` 并写一笔活动日志 `auth.login`。
- `GET /api/session` 回传目前用户、角色和权限代码清单，前端用它决定显示哪些菜单和按钮。

## 怎么触发
- `POST /api/login`（`throttle:login`：每分钟 5 次，按登录名 + IP）、`GET /api/session`、`POST /api/logout`
- 前端页面：`LoginPage.vue`

## 代码位置
| 档案 | 作用 |
| --- | --- |
| `app/Http/Controllers/SessionController.php` | 登录 / 取得 session / 登出 |
| `app/Http/Requests/LoginRequest.php` | 登录验证 |
| `app/Providers/AppServiceProvider.php` | `login` 限流设定 |
| `resources/js/pages/LoginPage.vue` | 登录页 |
| `tests/Feature/SessionControllerTest.php` | 测试 |

## 设定 / 资料表
- `users`（`status`、`last_login_at`）；`status` 的值见 `app/UserStatus.php`（Active / Inactive / Pending / Suspended）。

## 已知限制 / 待确认
- 登录失败不论账号不存在或密码错误，都回「No account matches that username or email.」（待确认：是否有意）。
- 设定里的 `lockout_attempts`、`session_timeout` 等只是存起来，app/ 里没看到执行（待确认）。
