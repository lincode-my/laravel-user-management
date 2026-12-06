# 08 · 公司设置

> 最后更新：2026-12-06 · 来源：初版（对照代码整理）· SPEC-000

## 做什么
- 公司层级设置存在数据库，只有一笔纪录（缺的话用默认值建立）。分成 5 个 section：appearance、localisation、branding、security、system。
- 安全设置里的密码规则（最短长度、大小写、数字、符号）套用到用户设定密码时（`Setting::passwordRule()`）。
- `GET /api/settings` 不需要登录（登录页要显示品牌）。
- 每次变更写活动日志 `setting.changed`。

## 怎么触发
- `GET /api/settings`、`PUT /api/settings/{section}`（需登录；权限在 `UpdateSettingRequest` 按 section 检查：`setting.update_appearance / localisation / branding / security`，system 用 `setting.update_security`）
- 前端页面：`SettingsPage.vue`

## 代码位置
| 档案 | 作用 |
| --- | --- |
| `app/Http/Controllers/SettingController.php` | 设置 API |
| `app/Models/Setting.php` | 模型、默认值、`passwordRule()` |
| `app/SettingSection.php` | section 对应的权限、资料组、日志文字 |
| `app/Http/Requests/UpdateSettingRequest.php` | 验证与授权 |
| `database/seeders/SettingSeeder.php` | 种子 |
| `tests/Feature/SettingControllerTest.php`、`SettingSeederTest.php` | 测试 |

## 设定 / 资料表
- `settings`：theme、app、security、notification、data、system（都是 JSON）。

## 已知限制 / 待确认
- 密码规则以外的安全项（`lockout_*`、`pwd_expiry_days`、`pwd_history`、`session_timeout`、`two_factor`、`ip_allowlist`）、notification（SMTP）、data（`page_size` 等）和 `maintenance`，app/ 里只看到储存，没看到被执行（待确认）。
- notification、data 两组没有对应的 section 路由（待确认）。
