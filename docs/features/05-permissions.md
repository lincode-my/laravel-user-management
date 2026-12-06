# 05 · 权限

> 最后更新：2026-12-06 · 来源：初版（对照代码整理）· SPEC-000

## 做什么
- 权限代码（格式 `resource.action`）的列表、查看、新增、编辑、删除、从所有角色卸下（detach）。
- 新增权限时自动指派给 `ADMIN` 角色。
- 系统权限不能删除；仍有角色持有的权限不能删除，要先 detach 或改成 Inactive。
- 权限检查由 `permission:<代码>` 中间件执行：列出的代码有任一个符合就放行，否则 403。

## 怎么触发
- `GET/POST /api/permissions`、`GET/PUT/DELETE /api/permissions/{permission}`、`POST /api/permissions/{permission}/detach`
- 权限：`permission.read / create / update / delete`
- 前端页面：`PermissionsPage.vue`、`PermissionFormPage.vue`

## 代码位置
| 档案 | 作用 |
| --- | --- |
| `app/Http/Controllers/PermissionController.php` | 权限 API |
| `app/Http/Middleware/EnsureUserHasPermission.php` | `permission:` 中间件 |
| `app/Models/Permission.php`、`app/PermissionStatus.php` | 模型与状态 |
| `tests/Feature/PermissionControllerTest.php` | 测试 |

## 设定 / 资料表
- `permissions`：code、name、description、resource、action、status、is_system。
- 种子权限：user.*、role.*、permission.*、setting.*、profile.*、activity-log.read（见 `RolePermissionSeeder.php`）。

## 已知限制 / 待确认
- `detach` 路由使用的是 `permission.delete` 权限。
