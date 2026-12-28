# GitHub Guide

**State on 29 December 2026:** this folder is a Git repository on this computer, branch `main`. It is **not** connected to GitHub, and nothing was uploaded. The two earlier repositories, `PlaySphere` and `PlaySphere-Admin`, were not changed.

## Proposal

| | |
|---|---|
| Name | `PlaySphere-Laravel` |
| Visibility | **Private** at first. Give your lecturer and your group access |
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

## Upload

1. On GitHub, create a new, **empty** and **private** repository with the name above. No README, no licence, no `.gitignore`.
2. In the project folder, replace `YOUR-NAME`:

```powershell
git remote add origin https://github.com/YOUR-NAME/PlaySphere-Laravel.git
```

```powershell
git push -u origin main
```

3. Open the repository in the browser and check that no `.env` is there.
4. Put the address into the report, section 2.

## Licence

None is chosen, and that is a decision too: without a licence, all rights stay with the authors, and others may look but not copy. Before you choose an open licence such as MIT, remember that artwork, games and brand names may belong to other people, and that everyone in the group has to agree.

## Working together

- One branch for each change, then a pull request.
- Run `php artisan test` before each upload.
- Everyone creates their own `.env` with the setup script. Never send `.env` around.
- A group member without the old accounts adds `-WithoutPlayers` to the setup.

## If a secret was uploaded by mistake

Change the password first. Deleting the file is not enough, because it stays in the history.
