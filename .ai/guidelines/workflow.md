# 开发规范与工作流

**本流程只适用于 AI agent（Claude Code / Cursor）。**

每个 request 都照这套流程走。**spec 没关闭就算没完成。**

## 1. 流程步骤与进入条件

依序执行，没满足进入下一步的条件就停在当前步骤。

| 步骤 | 做什么 | 进入下一步的条件 |
| --- | --- | --- |
| 1. 对齐 | 跟负责人对齐需求、做法与范围 | 负责人确认对齐结论 |
| 2. 开 spec | 开 `spec/NNNN-slug` 分支，复制 `docs/specs/TEMPLATE.md` 为 `docs/specs/NNNN-slug.md`，写入需求、对齐结论、验收条件、测试清单 | spec 已建立，上述栏位已填好 |
| 3. 先写测试 | 先写测试，运行并亲眼看到测试失败 | 失败的测试已存在；按第 2 节可以不写测试时，spec 的「不写测试的理由」栏已写明理由 |
| 4. 小 commit 实作 | 实作改动，每个 commit 只做一件事，讯息简短（见第 3 节） | 改动全部完成并已 commit |
| 5. 跑完整测试 | 运行 `docker compose exec -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e DB_URL= app composer test`，失败就修改后重跑 | 完整测试全部通过 |
| 6. 通知负责人 | spec 状态改为 `awaiting-approval`，按第 5 节通知 | 负责人回复 green light |
| 7. 建 PR | 按第 4 节建 PR 到 `main` | PR 已建立，拿到 PR 链接 |
| 8. 更新并关闭 spec | spec 填入 PR 链接，状态改为 `closed`，commit 并推送到同一个 PR | 关闭 spec 的 commit 已在 PR 里，流程结束 |

spec 的档名规则与状态含义见 `docs/specs/README.md`。

### 待负责人确认

- **步骤数**：简报写「7 个步骤」，实际列出 8 项。目前按上表 8 步执行，「建 PR」和「更新并关闭 spec」是否合成一步：**待负责人确认**。
- **PR review 要求修改**：负责人在 PR review 阶段要求修改时，目前的处理方式是把 spec 状态退回 `in-progress`、清楚记下要改什么，从步骤 3 重新走到步骤 8，沿用同一个分支和 PR（步骤 7 不重复建 PR）：**待负责人确认**。

## 2. 与 Boost 规则冲突时的例外

下列情况以本节为准，其他 Boost 规则照常遵守。

- **文档**：`docs/specs/` 是 `CLAUDE.md`「只在用户要求时才建文档」规则的例外，按本流程直接建立和更新 spec，不用另外等用户要求。
- **测试先行**：改到行为或逻辑，一定先写测试，并先看到它失败。
- **可以不写测试**：只有纯文案 / 样式 / 文档改动可以不写测试，但要在 spec 的「不写测试的理由」栏写明理由。
- **收尾测试**：全部改完后在 app 容器跑完整测试，不是最窄范围，直到全部通过：

```bash
docker compose exec -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e DB_URL= app composer test
```

**在 app 容器里跑任何测试（包括窄范围测试）都必须带这三个参数：`-e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e DB_URL=`。** 容器的环境变量指向开发数据库，而且优先于 `phpunit.xml`，漏带参数会清空开发数据库。

开发过程中跑窄范围测试的写法（`composer test` 会先清掉 config 缓存）：

```bash
docker compose exec -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e DB_URL= app composer test -- --filter=testName
```

## 3. commit 规范

- 使用 Conventional Commits：`<type>: <description>`。
- type 限 `feat` / `fix` / `test` / `refactor` / `docs` / `chore`。
- 整行 72 字以内。
- 用英文祈使句，结尾不加句号。
- 一个 commit 只做一件事。
- `test:` commit 排在对应的 `feat:` / `fix:` 前面。

正例（依 commit 先后顺序）：

```text
test: cover password policy on user creation
feat: enforce password policy on user creation
docs: close spec 0001
```

反例（引用本仓库现有的历史风格）：

| 反例 | 问题 |
| --- | --- |
| `Add the Laravel admin console UI.` | 没有 type，结尾有句号 |
| `Store company settings in the database so an admin password policy applies to every user.` | 整句说明，没有 type，有句号，超过 72 字 |
| `Make the console usable on a phone and inset select arrows from the field edge.` | 一个 commit 做了两件事，没有 type，有句号，超过 72 字 |

## 4. 分支与 PR

- 每个 spec 开一个 `spec/NNNN-slug` 分支，`NNNN-slug` 与 spec 档名一致。
- 拿到 green light 之前不建 PR。
- 拿到 green light 后推送分支，用 `gh pr create --base main` 建 PR 到 `main`。
- 关闭 spec 的 commit 放在同一个 PR 里：建 PR 后填入链接、状态改为 `closed`，commit 后推送到同一个分支，不另开 PR。

## 5. 通知方式

1. 把 spec 状态改为 `awaiting-approval`。
2. 在对话里停下来，给出变更摘要和测试结果。
3. 等负责人回复 green light 才继续。

通知只在对话里进行，不接 Slack / Telegram。
