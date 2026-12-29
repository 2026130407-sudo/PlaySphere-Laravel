/* PlaySphere game catalogue. BUILTIN: the 24 supplied games as they came with the website; database/data/catalogue.json has the same values.
   goal  = the exact event that counts as a verified completion (reported by games/ps-bridge.js)
   conn  = false when the game has no reliable completion event (plays fine, earns no reward)
   mp    = multiplayer note (only listed if the game really has it)
   cdn   = the game loads its UI/engine from a CDN, so it needs an internet connection        */
const BUILTIN=[
 {id:'2048',t:'2048',c:'Puzzle',dur:'5-15 min',d:'Slide and merge numbered tiles on a 4x4 grid.',how:'Arrow keys or swipe.',goal:'Reach the 2048 tile',conn:true},
 {id:'ball-pool',t:'8-Ball Pool',c:'Sports',dur:'5-10 min',d:'Billiards against a bot: sink your group, then the 8-ball.',how:'Drag back from the cue ball to aim and set power, release to shoot.',goal:'Win a frame against the bot',conn:true,mp:'2P online (PeerJS)',cdn:'online'},
 {id:'bingo',t:'Bingo Neon',c:'Casual',dur:'5-10 min',d:'Solo bingo against AI callers with selectable winning patterns.',how:'Call balls with Space, dab numbers, press B to claim BINGO.',goal:'Claim a valid BINGO',conn:true,mp:'Room play (same browser)',cdn:true},
 {id:'block-blast',t:'Block Blast',c:'Puzzle',dur:'5-15 min',d:'Place block shapes to clear rows and columns until no move is left.',how:'Drag pieces onto the board.',goal:'End a run with 500+ points',conn:true},
 {id:'bull-rush',t:'Bull Rush',c:'Arcade',dur:'3-8 min',d:'Three-lane endless runner: collect orbs and smash through with Bull Charge.',how:'Left/Right or A/D to change lane, Space to charge.',goal:'Reach a 1,500 score milestone',conn:true},
 {id:'candy-crush',t:'Candy Crush',c:'Puzzle',dur:'5-15 min',d:'Match-three candies to hit each level\'s target score.',how:'Click or tap two neighbouring candies to swap.',goal:'Clear a level',conn:true},
 {id:'clatter-street',t:'Clatter Street',c:'Strategy',dur:'5-10 min',d:'Run busy kitchens: cook, serve and keep customers happy before the shift ends.',how:'Mouse or touch; see the in-game guide.',goal:'Finish a shift with at least one star',conn:true},
 {id:'clumsy-bird',t:'Clumsy Bird',c:'Arcade',dur:'2-5 min',d:'Tap to flap through the gaps without touching a pipe.',how:'Click, tap or press Space.',goal:'Score 25+ in a run',conn:true},
 {id:'connect-four',t:'Connect Four',c:'Strategy',dur:'3-8 min',d:'Drop discs and connect four in a row before the AI does.',how:'Click a column or press 1-7.',goal:'Win a round',conn:true,mp:'2P online (PeerJS)',cdn:'online'},
 {id:'cyber-recon',t:'Cyber-Recon',c:'Arcade',dur:'5-15 min',d:'Top-down sector missions: clear the area and reach the exit.',how:'See the in-game controls.',goal:'Clear a sector',conn:true,cdn:true},
 {id:'feather-rally',t:'Feather Rally',c:'Sports',dur:'5-10 min',d:'Badminton career and quick matches with gear upgrades.',how:'See the in-game guide.',goal:'Win a match',conn:true},
 {id:'lantern-fist',t:'Lantern Fist',c:'Arcade',dur:'5-15 min',d:'3D one-on-one fighter with best-of-three rounds and 24 arcade levels.',how:'Walk, block, punch, kick and use special moves; see How to play.',goal:'Win an Arcade fight',conn:true,mp:'2 players, one device',cdn:true},
 {id:'last-delivery',t:'Last Delivery',c:'Arcade',dur:'3-8 min',d:'Race through the streets to complete your final delivery.',how:'See the in-game controls.',goal:'Complete the delivery',conn:true,cdn:true},
 {id:'liquid-sort',t:'Liquid Sort',c:'Puzzle',dur:'3-10 min',d:'Pour coloured liquids until every tube holds a single colour.',how:'Click a tube, then the tube to pour into.',goal:'Solve a level',conn:true},
 {id:'match-it-up',t:'Match It Up!',c:'Memory',dur:'2-5 min',d:'Flip cards and find all the matching pairs. Three difficulty levels.',how:'Click or tap cards.',goal:'Match every pair',conn:true},
 {id:'pac-man',t:'Pac-Man',c:'Arcade',dur:'5-10 min',d:'Eat every dot, avoid the ghosts and use power pellets.',how:'Arrow keys or WASD.',goal:'Collect all the dots',conn:true},
 {id:'ping-pong',t:'Ping Pong 3D',c:'Sports',dur:'3-8 min',d:'First to 11 against the AI in a 3D table-tennis match.',how:'Move the mouse or touch to aim, Space to serve.',goal:'Win a match',conn:true,mp:'2P online (PeerJS)',cdn:true},
 {id:'snake',t:'Snake Rush',c:'Arcade',dur:'3-8 min',d:'Snake on a snack grid with a turbo dash.',how:'Arrow keys, WASD or swipe; Space for turbo.',goal:'Reach the 500-point milestone',conn:true},
 {id:'snaker-io',t:'Snaker.io',c:'Arcade',dur:'5+ min',d:'Open-arena snake battle: grow by eating and cut off rivals.',how:'Mouse or WASD to steer, click or Space to boost.',goal:'No completion event (endless arena)',conn:false,cdn:true},
 {id:'star-circuit',t:'Star Circuit',c:'Sports',dur:'5-10 min',d:'Kart racing: collect stars and finish on the podium.',how:'Keyboard; see the in-game controls.',goal:'Finish a single-player race in 1st place',conn:true,mp:'2 players, split screen',cdn:true},
 {id:'sudoku',t:'Sudoku',c:'Puzzle',dur:'5-20 min',d:'Fill the grid so each row, column and box holds 1-9.',how:'Select a cell and enter a number.',goal:'Solve a puzzle',conn:true},
 {id:'tic-tac-toe',t:'Tic-Tac-Toe',c:'Strategy',dur:'1-3 min',d:'Three in a row against an Easy, Medium or Impossible AI.',how:'Click a cell.',goal:'Beat the AI',conn:true,mp:'2P online (Firebase)',cdn:true},
 {id:'till-town',t:'Till Town',c:'Strategy',dur:'5-10 min',d:'Run a corner shop: stock shelves, serve customers and make a profit.',how:'WASD/drag to look and move, E to interact; see How to play.',goal:'End a trading day in profit',conn:true,cdn:true},
 {id:'world-flags-quiz',t:'World Flags Quiz',c:'Quiz',dur:'3-6 min',d:'Name the country for each flag before the timer runs out.',how:'Click an answer or press 1-4.',goal:'Score 25 points in one run',conn:true,cdn:true}
];
const HUE={Arcade:'#a855f7,#22d3ee',Puzzle:'#2563eb,#22d3ee',Strategy:'#7c3aed,#2563eb',Sports:'#0891b2,#22c55e',Memory:'#ec4899,#a855f7',Quiz:'#f59e0b,#ec4899',Casual:'#14b8a6,#2563eb'};
/* The library itself comes from Game Management: PS_BOOT.games has every published game with its current title, category and cover.
   Uploaded and external games are only there. "src" is their source and "conn" is never true for them. */
const CATALOG=((window.PS_BOOT||{}).games||BUILTIN).map(g=>({cdn:(BUILTIN.find(b=>b.id===g.id)||{}).cdn,...g}));
const CATS=[...new Set(['Arcade','Puzzle','Strategy','Sports','Memory','Quiz','Casual',...CATALOG.map(g=>g.c)])];
const gameById=id=>CATALOG.find(g=>g.id===id);
/* also for games in the history of a player that are not in the library any more */
const gameTitle=id=>(gameById(id)||{t:((window.PS_BOOT||{}).formerGames||{})[id]||(BUILTIN.find(g=>g.id===id)||{t:id}).t}).t;
