const fs = require('fs');
let c = fs.readFileSync('resources/views/home.php', 'utf8');
const positions = ['top:7%;left:10%', 'top:3%;right:2%', 'bottom:17%;left:-1%', 'bottom:5%;right:8%', 'top:45%;right:-2%'];
const coords = [['18','-60'],['40','-10'],['-12','55'],['-35','-30'],['8','120']];
positions.forEach((pos, i) => {
  const from = `style="${pos}"`;
  const to = `data-lat="${coords[i][0]}" data-lon="${coords[i][1]}"`;
  if (!c.includes(from)) { console.log('MISS pos:', pos); process.exitCode = 1; return; }
  c = c.split(from).join(to);
});
c = c.split('style="color: var(--purple)"').join('style="color: var(--coral)"');
fs.writeFileSync('resources/views/home.php', c);
console.log('chips wired:', (c.match(/data-lat=/g) || []).length);
