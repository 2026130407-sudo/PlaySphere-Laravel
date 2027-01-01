# GitHub Guide

**State on 2 January 2027:** the project is in the public repository https://github.com/2026130407-sudo/PlaySphere-Laravel, branch `main`. Everybody can read it, only the owner can change it. The two earlier repositories, `PlaySphere` and `PlaySphere-Admin`, were not changed.

## The repository

| | |
|---|---|
| Name | `PlaySphere-Laravel` |
| Visibility | **Public** since 29 December 2026. Changing files needs an invitation: Settings, Collaborators. Never add names, student numbers or private contact data to the files |
| Description | PlaySphere: wellness and gaming website with an article approval system. Laravel 13, MySQL 8, Bootstrap 5.3 |
| Why a new repository | The two old ones hold different programs with their own history. Nothing can be lost there |

GitHub only stores the code. GitHub Pages cannot run Laravel or MySQL.

## What was checked

- `.env`, `vendor`, `node_modules`, `public/build`, logs, `.sql`, `.zip` and `.pdf` files are ignored.
- The files were searched for passwords, keys, private email addresses and data of real players.
- No file is larger than GitHub's limit of 100 MB. The whole project is about 110 MB because of the original artwork.
- Pictures show only made-up accounts.

Look at the list yourself. This changes nothing:

```powershell
git ls-files
```

## Upload later changes

In the project folder, first look at what changed, then save and upload it:

```powershell
git status
```

```powershell
git add -A
```

```powershell
git commit -m "What was changed"
```

```powershell
git push
```

Upload only the branch `main`. The tag `checkpoint-before-final-qa` is a local safety copy from before the final test.

## Get the project on another computer

```powershell
git clone https://github.com/2026130407-sudo/PlaySphere-Laravel.git
```

Then follow [INSTALLATION_GUIDE.md](INSTALLATION_GUIDE.md). The passwords and accounts are not in the repository.

## Licence

None is chosen, and that is a decision too: without a licence, all rights stay with the authors, and others may look but not copy. Before you choose an open licence such as MIT, remember that artwork, games and brand names may belong to other people, and that everyone in the group has to agree.

## Working together

- One branch for each change, then a pull request.
- Run `php artisan test` before each upload.
- Everyone creates their own `.env` with the setup script. Never send `.env` around.
- A group member without the old accounts adds `-WithoutPlayers` to the setup.

## If a secret was uploaded by mistake

Change the password first. Deleting the file is not enough, because it stays in the history.
