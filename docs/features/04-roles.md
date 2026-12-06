# 04 · 角色

> 最后更新：2026-12-06 · 来源：初版（对照代码整理）· SPEC-000

## 做什么
- 角色的列表、查看、新增、编辑、删除、复制（复制连权限一起复制，code 加 `_COPY` 后缀）。
- 角色可指派一组权限（需要 `role.assign_permission`）。
- 系统角色（`is_system`）不能删除；还有用户（含已删除用户）持有的角色不能删除；不能停用自己正在使用的角色。
- 预设角色：`ADMIN`、`USER`（`USER` 只有 `profile.read`、`profile.update`）。

## 怎么触发
- `GET/POST /api/roles`、`GET/PUT/DELETE /api/roles/{role}`、`POST /api/roles/{role}/duplicate`
- 权限：`role.read / create / update / delete / assign_permission`
- 前端页面：`RolesPage.vue`、`RoleFormPage.vue`

## 代码位置
| 档案 | 作用 |
| --- | --- |
| `app/Http/Controllers/RoleController.php` | 角色 API |
| `app/Models/Role.php` | 模型（`syncPermissionCodes`、`uniqueCopyCode`） |
| `app/RoleStatus.php` | Active / Inactive |
| `database/seeders/RolePermissionSeeder.php` | 预设角色与权限 |
| `tests/Feature/RoleControllerTest.php`、`RolePermissionSeederTest.php` | 测试 |

## 设定 / 资料表
- `roles`、`permission_role`（pivot）。

## 已知限制 / 待确认
- 角色为 Inactive 时，持有者的权限清单为空（`User::permissionCodes()`）。
- `ADMIN` 拥有哪些权限以 seeder 为准，是否「全部」待确认。
