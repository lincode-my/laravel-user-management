# 功能地图（laravel-user-management 现在能做什么）

> 每个 request 结束时更新受影响的档案，并在这里改「最后更新」。内容以这里和代码为准。

| # | 功能 | 一句话 | 最后更新 |
| --- | --- | --- | --- |
| 01 | [登录与会话](01-auth-session.md) | 用户名 / 邮箱登录、取得 session 与权限清单、登出，登录有限流 | SPEC-000 |
| 02 | [忘记密码与重设链接](02-reset-link.md) | 自助忘记密码，管理员可寄重设链接 | SPEC-000 |
| 03 | [用户管理](03-users.md) | 用户的增删改查、状态、还原、导出 CSV | SPEC-000 |
| 04 | [角色](04-roles.md) | 角色增删改查、复制、指派权限 | SPEC-000 |
| 05 | [权限](05-permissions.md) | 权限代码管理与 `permission:` 中间件 | SPEC-000 |
| 06 | [活动日志](06-activity-log.md) | 记录并列出谁做了什么 | SPEC-000 |
| 07 | [个人资料与主题](07-profile-theme.md) | 改自己的资料、密码、主题 | SPEC-000 |
| 08 | [公司设置](08-settings.md) | 外观、本地化、品牌、安全、系统设置，含密码规则 | SPEC-000 |

开发流程见根目录 `CLAUDE.md`；每个 request 的 spec 在 `docs/specs/`。
