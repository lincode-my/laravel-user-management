# 06 · 活动日志

> 最后更新：2026-12-06 · 来源：初版（对照代码整理）· SPEC-000

## 做什么
- 记录谁做了什么：登录、用户 / 角色 / 权限 / 设置的变更、个人资料变更。
- 提供列表（新到旧）给活动日志页和仪表板的活动卡。

## 怎么触发
- 写入：各 controller 调用 `ActivityLog::record($user, $action, $description)`
- 读取：`GET /api/activity`（权限 `activity-log.read`）
- 前端页面：`ActivityPage.vue`、`DashboardPage.vue`

## 代码位置
| 档案 | 作用 |
| --- | --- |
| `app/Http/Controllers/ActivityController.php` | 列表 API |
| `app/Models/ActivityLog.php` | 模型与 `record()` |
| `app/Http/Resources/ActivityLogResource.php` | 输出格式 |
| `tests/Feature/ActivityControllerTest.php` | 测试 |

## 设定 / 资料表
- `activity_logs`：user_id、action、description、时间戳。

## 已知限制 / 待确认
- 列表一次回传全部纪录，没有分页或筛选。
- 设定里的 `audit_retention_days` 在 app/ 里没看到清理逻辑（待确认）。
