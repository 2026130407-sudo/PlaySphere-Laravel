# Real-Device Test Checklist

PlaySphere was tested in Google Chrome with simulated screen sizes and simulated touch. **No real phone or tablet was used.** This list is for the tests on your own devices. It takes about 15 minutes for each device.

Result for each line: **OK**, **FAULT** (write down what happened) or **-** (not possible on this device).

## 1. Open PlaySphere on a phone or tablet

The start file answers only on the computer itself. For this test PlaySphere has to answer in your home network too.

1. Connect the computer and the phone to the same Wi-Fi. Use your home network, never a public one: everybody in that network can open the page during the test.
2. Close the PlaySphere window if it is open.
3. Open PowerShell and start PlaySphere for the network:

   ```powershell
   cd D:\laragon\www\PlaySphere-Laravel\public; php -d expose_php=0 -S 0.0.0.0:8001 ..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php
   ```

   If Windows asks about the firewall, allow **private networks** only.
4. Find the address of the computer in a second PowerShell window. It usually starts with `192.168.`:

   ```powershell
   ipconfig | Select-String IPv4
   ```

5. Open `http://<that address>:8001` in the browser of the phone.
6. After the test, press Ctrl + C in the first window and start PlaySphere with `start-playsphere.bat` as usual.

Two things cannot be tested this way:

- **Sign in with Google.** Google accepts only the address `http://127.0.0.1:8001`, so test it on the computer.
- **Fullscreen on an iPhone.** Safari on an iPhone has no fullscreen for web pages. The button is hidden there on purpose.

Everything you do with your own account during the test is real progress in your account. Use an extra account if you do not want that.

## 2. Devices

| | Phone | Tablet or iPad | Windows laptop | Desktop computer |
|---|---|---|---|---|
| Model | | | | |
| System and version | | | | |
| Browser and version | | | | |
| Date, tested by | | | | |

Test in Chrome and, on Apple devices, in Safari. Hold the phone and tablet upright and sideways.

## 3. Player pages

| No. | Do this | Expected | Phone | Tablet | Laptop | Desktop |
|--:|---|---|---|---|---|---|
| 1 | Open Home and scroll to the end | Nothing is cut off, the page does not move sideways | | | | |
| 2 | Open and close the menu (☰), also with a tap beside it | Opens and closes, every entry is easy to hit | | | | |
| 3 | Change between Dark and Light Mode, load the page again | All text is readable, the choice is kept | | | | |
| 4 | Register an extra account, first with an empty form | Clear messages, the page does not zoom in by itself (iPhone) | | | | |
| 5 | Log out and log in again | The keyboard does not hide the field you type in | | | | |
| 6 | Game Library: search, choose a category | The list changes, covers are not stretched | | | | |
| 7 | About, Contact, Play & Learn, an article | Easy to read without zooming | | | | |
| 8 | Community: write, like and delete a post, change the leaderboard period | Works by touch | | | | |
| 9 | Profile: all four tabs and Settings | Tabs can be moved with a finger, numbers are readable | | | | |
| 10 | Edit profile and change password | The window fits, its end can be reached with the keyboard open | | | | |
| 11 | Avatar Studio: choose a hero, save, load again | The hero is kept | | | | |
| 12 | Immersive Mode: next, previous, close | The whole figure is visible, Close is easy to find | | | | |
| 13 | Achievements, Rewards Vault, Daily Challenges | Cards are complete | | | | |
| 14 | Turn the device on any page | The layout adapts at once | | | | |

## 4. Games

Play each game for about one minute. Check: it starts by touch, the whole field is visible, the controls react, Restart and Library work, the sound can be turned off.

| Game | Phone upright | Phone sideways | Tablet | Laptop |
|---|---|---|---|---|
| 2048 | | | | |
| 8-Ball Pool | | | | |
| Bingo Neon | | | | |
| Block Blast | | | | |
| Bull Rush | | | | |
| Candy Crush | | | | |
| Clatter Street | | | | |
| Clumsy Bird | | | | |
| Connect Four | | | | |
| Cyber-Recon | | | | |
| Feather Rally | | | | |
| Lantern Fist | | | | |
| Last Delivery | | | | |
| Liquid Sort | | | | |
| Match It Up! | | | | |
| Pac-Man | | | | |
| Ping Pong | | | | |
| Snake Rush | | | | |
| Snaker.io (never gives rewards) | | | | |
| Star Circuit | | | | |
| Sudoku | | | | |
| Tic-Tac-Toe | | | | |
| Till Town | | | | |
| World Flags Quiz | | | | |

Also finish one game while logged in: the message shows +150 XP and +75 PTS, the same game gives nothing a second time that day.

## 5. Admin side (`/admin`)

Use your own administrator account. Do not save changes you do not want to keep.

| No. | Do this | Expected | Phone | Tablet | Laptop | Desktop |
|--:|---|---|---|---|---|---|
| 1 | Log in, open and close the menu | Every section can be reached | | | | |
| 2 | Dashboard | Cards and the chart are readable | | | | |
| 3 | Articles, Users, All games | Lists are complete, no sideways scrolling | | | | |
| 4 | Open a new article, do not save it | Fields and buttons fit | | | | |
| 5 | Open a confirmation window, press Cancel | It fits and closes | | | | |
| 6 | Change the theme, go back to PlaySphere | The same theme on both sides | | | | |

## 6. Computer only

| No. | Do this | Expected | Result |
|--:|---|---|---|
| 1 | Sign in with Google at `http://127.0.0.1:8001/login` with a real account | You come back logged in as a player | |
| 2 | Use Tab and Enter only on Home and Login | You can always see where you are | |
| 3 | Zoom the browser to 200% | Nothing overlaps | |

## 7. Faults found

| Device and browser | Page or game | What happened | Picture |
|---|---|---|---|
| | | | |
