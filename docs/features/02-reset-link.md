# 02 · 忘记密码与重设链接

> 最后更新：2026-12-06 · 来源：初版（对照代码整理）· SPEC-000

## 做什么
- 登录页的「忘记密码」：输入用户名或邮箱，系统对 Active 账号寄出重设链接；不论账号是否存在都回同一句话，避免被探测。
- 有权限的管理员可对某个用户寄出重设链接（写活动日志 `user.password_reset`）。

## 怎么触发
- `POST /api/forgot-password`（`throttle:login`）
- `POST /api/users/{user}/password-reset`（权限 `user.reset_password`）

## 代码位置
| 档案 | 作用 |
| --- | --- |
| `app/Http/Controllers/PasswordResetLinkController.php` | 忘记密码 |
| `app/Http/Controllers/UserController.php`（`resetPassword`） | 管理员寄重设链接 |
| `app/Http/Requests/ForgotPasswordRequest.php` | 验证 |

## 设定 / 资料表
- 使用 Laravel 内建的 reset broker（资料表见 `database/migrations/0001_01_01_000000_create_users_table.php`）。

## 已知限制 / 待确认
- 前端和 API 里没有看到「用链接设定新密码」的页面或路由（待确认）。
- 邮件实际寄送取决于 mail 设定（待确认）。
