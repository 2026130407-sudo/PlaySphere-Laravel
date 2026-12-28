/* ===== DEMO PROFILES: fictional, for presentation only =====
   They exist only in this file: no account, no password, no database record, no real XP. The server knows nothing about their scores.
   Shown, always labelled, below the leaderboard (never in the ranking) and as sample posts (js/main.js reads DEMO).
   To switch them off, set DEMO_ON to false.
   Fields: name, hero, XP [all time, month, week], share of XP that is also points, daily challenges claimed, different games, favourite game, bio, activity. */
const DEMO_ON=true;
const DEMO=(()=>{if(!DEMO_ON)return {users:[],posts:[]};
const users=[
 ['CelesteMoon','mirae',[23840,3420,860],.4,64,21,'Candy Crush','Collects badges and quiet evenings. Tea first, then puzzles.',['Collected Starlight Crystal Crown','Claimed Morning Serenity Check-In','Completed Candy Crush']],
 ['KairoZen','zerox',[21470,4180,1240],.42,51,18,'Sudoku','Night owl learning to log off on time. Sudoku is my off switch.',['Completed Sudoku','Logged a Relaxed mood','Completed Match It Up!']],
 ['SoraSerenity','priest-5',[17960,2750,640],.34,58,12,'Liquid Sort','Slow mornings, soft music and one level at a time.',['Completed Liquid Sort','Collected Lotus Meditation Aura','Logged a Happy mood']],
 ['NovaLotus','sylwen',[14620,3890,1580],.45,33,20,'Star Circuit','Here for the races, staying for the breathing breaks.',['Completed Star Circuit','Completed Snake Rush','Claimed Variety Player']],
 ['MiloCloud','archer-m3',[12380,1960,410],.36,29,9,'World Flags Quiz','Geography nerd. Ask me about flags with animals on them.',['Completed World Flags Quiz','Claimed Victory Lap','Collected Neon Galaxy Hoodie']],
 ['ElenaDream','mystic-17',[9740,2480,930],.38,24,14,'Match It Up!','Artist between projects. Small games help me reset.',['Completed Match It Up!','Switched hero to Moonlit Regent','Claimed Hero Style Quest']],
 ['BambuByte','kaelthor',[8150,3060,1120],.44,14,15,'Block Blast','Backend developer, weekend hiker, block stacker.',['Completed Block Blast','Completed 2048','Logged a Neutral mood']],
 ['LunaVale','nyx',[6890,1540,270],.3,22,7,'Bingo Neon','Bingo champion of my living room.',['Completed Bingo Neon','Logged a Relaxed mood','Claimed Community Encourager']],
 ['TidalRook','armor-m5',[5430,2210,780],.43,11,8,'Connect Four','Thinks four moves ahead. Loses anyway, sometimes.',['Completed Connect Four','Completed Tic-Tac-Toe','Reached Level 6']],
 ['MossyPixel','seraphine',[4260,1830,560],.33,12,6,'Till Town','Plant parent running a tiny shop in Till Town.',['Completed Till Town','Reached Level 5','Claimed Morning Serenity Check-In']],
 ['EmberWilds','draven',[3180,1650,390],.41,6,7,'Lantern Fist','Boxing on Tuesdays, Lantern Fist on every other day.',['Completed Lantern Fist','Completed Bull Rush','Logged a Tired mood']],
 ['StarlitFern','vexa',[2340,1290,480],.36,7,5,'Snake Rush','Student. Plays one round between study blocks.',['Completed Snake Rush','Claimed Victory Lap','Logged a Happy mood']],
 ['QuietComet','norse-4',[1570,1120,210],.38,3,4,'Pac-Man','New here and enjoying the calm.',['Completed Pac-Man','Completed Feather Rally','Reached Level 2']],
 ['PetalDash','armor-f2',[880,880,350],.34,2,3,'Clumsy Bird','Twenty-five pipes or it did not happen.',['Completed Clumsy Bird','Completed Ping Pong 3D','Claimed Victory Lap']],
 ['DuskOtter','assassin-m5',[420,420,120],.36,1,2,'8-Ball Pool','Just joined. Still choosing a hero.',['Completed 8-Ball Pool','Completed Tic-Tac-Toe','Switched hero to Moonsteel Blade']]
].map(([name,hero,xp,share,quests,distinct,fav,bio,acts])=>{const pts=xp.map(x=>Math.floor(x*share/75)*75);return {name,hero,quests,distinct,fav,bio,acts,games:pts[0]/75,level:1+Math.floor(xp[0]/1000),xp:{alltime:xp[0],monthly:xp[1],weekly:xp[2]},pts:{alltime:pts[0],monthly:pts[1],weekly:pts[2]}}});
/* id (never reuse one: a guest's likes and comments are kept under it), author, text, sample likes, comments */
const posts=[
 [101,'CelesteMoon','Just added the Starlight Crystal Crown badge from the Rewards Vault to my collection!',48,['TidalRook: Congrats!! That one takes a lot of points.']],
 [102,'KairoZen','Evening ritual check-in: a few rounds of Sudoku and Match It Up before bed is my favourite way to end the day.',35,['SoraSerenity: Sudoku is my nightly go-to too!']],
 [103,'MossyPixel','Level 5! My little shop in Till Town finally ended a day in profit.',21,['BambuByte: Shelves first, checkout second. Works every time.','ElenaDream: Well earned!']],
 [104,'SoraSerenity','Logged my mood every morning this week. Seeing the calm days line up on the chart is oddly motivating.',29,[]],
 [105,'MiloCloud','Which game do you open first when you only have five minutes? For me it is World Flags Quiz.',17,['PetalDash: Clumsy Bird. It is over in ten seconds, so I get thirty tries.','LunaVale: Match It Up, always.']],
 [106,'NovaLotus','First place in Star Circuit after about a dozen tries. Taking a stretch break before the next race.',26,[]],
 [107,'EmberWilds','Long day. One Lantern Fist fight, some water, then screens off. Good night, everyone.',14,['QuietComet: Rest well!']],
 [108,'StarlitFern','Tip for students: one round of Snake Rush between study blocks, and then a short walk.',19,[]]
].map(([id,name,text,likes,cms])=>({id,name,text,likes,cms}));
return {users,posts}})();
