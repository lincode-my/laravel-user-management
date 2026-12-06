# 03 · 用户管理

> 最后更新：2026-12-06 · 来源：初版（对照代码整理）· SPEC-000

## 做什么
- 列出所有用户（含已软删除的）、查看、新增、编辑、改状态、删除（软删除）、还原。
- 导出 CSV（`users.csv`：用户名、姓名、邮箱、国码、电话、角色、状态、建立时间）。
- 不能删除自己，也不能把自己改成非 Active。
- 每个操作都写活动日志。

## 怎么触发
- `GET/POST /api/users`、`GET/PUT/DELETE /api/users/{user}`、`PATCH /api/users/{user}/status`、`POST /api/users/{user}/restore`、`GET /api/users/export`
- 权限：`user.read / create / update / delete / restore / export`
- 前端页面：`UsersPage.vue`、`UserFormPage.vue`

## 代码位置
| 档案 | 作用 |
| --- | --- |
| `app/Http/Controllers/UserController.php` | 用户 API |
| `app/Http/Requests/StoreUserRequest.php`、`UpdateUserRequest.php`、`UpdateUserStatusRequest.php` | 验证 |
| `app/Http/Resources/UserResource.php` | 输出格式 |
| `app/Models/User.php` | 模型（`SoftDeletes`、`role()`、`permissionCodes()`） |
| `tests/Feature/UserControllerTest.php` | 测试 |

## 设定 / 资料表
- `users`：username、first_name、last_name、email、country_code、country_iso、phone_number、role_id、status、theme_preset、theme_mode、last_login_at、deleted_at。

## 已知限制 / 待确认
- 列表一次回传全部用户，API 没有分页（待确认：分页是否在前端做）。
- 设定里的 `max_export_rows` 在 app/ 里没看到被使用（待确认）。
