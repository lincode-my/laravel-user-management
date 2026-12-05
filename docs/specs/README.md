# Specs

`docs/specs/` 是放 spec 的位置。每个 request 跟负责人对齐后，复制 [TEMPLATE.md](TEMPLATE.md) 开一份 spec。

## 档名规则

档名格式是 `NNNN-slug.md`，例如 `0001-add-user-search.md`。

- `NNNN`：四位数字流水号，从 `0001` 开始，新 spec 用现有最大号码加一。
- `slug`：小写 kebab-case。

## 状态

| 状态 | 含义 | 切换时机 |
| --- | --- | --- |
| `open` | 已对齐，spec 已建立，还没动工 | 建立 spec 时 |
| `in-progress` | 正在写测试或实作 | 开始写测试时（建议默认值，**待负责人确认**） |
| `awaiting-approval` | 改动完成，等负责人给 green light | 完整测试全部通过、通知负责人时 |
| `closed` | 已完成 | 拿到 green light 并建 PR 后，填上 PR 链接时 |

**spec 没关闭就算没完成。**
