# 07 · 个人资料与主题

> 最后更新：2026-12-06 · 来源：初版（对照代码整理）· SPEC-000

## 做什么
- 用户修改自己的名字和邮箱、修改自己的密码、选择自己的主题预设和明暗模式。
- 公司设置里的主题被锁定（`theme.lock`）时，个人不能改主题。

## 怎么触发
- `PUT /api/profile`、`PUT /api/profile/password`、`PATCH /api/profile/theme`（权限 `profile.update`）
- 前端页面：`ProfilePage.vue`

## 代码位置
| 档案 | 作用 |
| --- | --- |
| `app/Http/Controllers/ProfileController.php` | 个人资料 API |
| `app/Http/Requests/UpdateProfileRequest.php`、`UpdatePasswordRequest.php`、`UpdateThemeRequest.php` | 验证 |
| `tests/Feature/ProfileControllerTest.php` | 测试 |

## 设定 / 资料表
- `users.theme_preset`、`users.theme_mode`。

## 已知限制 / 待确认
- 改资料、改密码会写活动日志；改主题不会写。
