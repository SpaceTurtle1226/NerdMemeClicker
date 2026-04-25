<?php
session_start();

// ============================================
// CHAOS MEME CLICKER - 정신 없는 밈 클릭커 게임
// ============================================

$gameFile = 'game_data.json';
$imgDir = 'images/';

function loadGameData() {
    global $gameFile;
    if (file_exists($gameFile)) {
        return json_decode(file_get_contents($gameFile), true);
    }
    return [
        'score' => 0,
        'totalClicks' => 0,
        'clickPower' => 1,
        'autoClicker' => 0,
        'units' => [],
        'upgrades' => [],
        'chaosLevel' => 0,
        'achievements' => [],
        'lastSave' => time(),
        'theme' => [
            'bg' => '',
            'unit_panel' => '',
            'buy_panel' => '',
            'score_panel' => '',
            'stats_panel' => ''
        ]
    ];
}

function saveGameData($data) {
    global $gameFile;
    $data['lastSave'] = time();
    file_put_contents($gameFile, json_encode($data, JSON_PRETTY_PRINT));
}

function getImages($dir, $prefix = '') {
    $images = [];
    $exts = ['png', 'jpg', 'jpeg', 'gif', 'webp'];
    if (!is_dir($dir)) return $images;
    $files = scandir($dir);
    foreach ($files as $file) {
        if ($file[0] === '.') continue;
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (in_array($ext, $exts)) {
            $images[] = $dir . $file;
        }
    }
    return $images;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

if ($action) {
    header('Content-Type: application/json');
    $data = loadGameData();
    
    switch ($action) {
        case 'click':
            $power = $data['clickPower'];
            $chaosBonus = floor($data['chaosLevel'] / 10) * rand(1, $data['chaosLevel'] + 1);
            $points = $power + $chaosBonus;
            
            $data['score'] += $points;
            $data['totalClicks']++;
            
            $achieves = [1=>'👆 primeiro!',100=>'💯 100!',1000=>'🧮 1000!',10000=>'🔟 10000!',100000=>'👑 lenda'];
            foreach ($achieves as $c=>$n) {
                if ($data['totalClicks'] >= $c && !isset($data['achievements'][$c])) {
                    $data['achievements'][$c] = $n;
                }
            }
            if (rand(1,100) <= $data['chaosLevel'] + 1) $data['chaosLevel']++;
            
            saveGameData($data);
            echo json_encode(['score'=>$data['score'],'pointsEarned'=>$points,'chaosBonus'=>$chaosBonus,'chaosLevel'=>$data['chaosLevel'],'totalClicks'=>$data['totalClicks']]);
            exit;
            
        case 'buy':
            $type = $_POST['type'] ?? '';
            $id = $_POST['id'] ?? '';
            $cost = $_POST['cost'] ?? 0;
            
            if ($data['score'] >= $cost) {
                $data['score'] -= $cost;
                if ($type === 'unit') {
                    if (!isset($data['units'][$id])) $data['units'][$id] = 0;
                    $data['units'][$id]++;
                    $effs = [
                        'mouse'=>['p'=>1,'a'=>0],'cat'=>['p'=>5,'a'=>0],'doge'=>['p'=>10,'a'=>1],
                        'pepe'=>['p'=>25,'a'=>3],'wojak'=>['p'=>50,'a'=>5],'gigachad'=>['p'=>100,'a'=>10],
                        'simp'=>['p'=>200,'a'=>20],'npc'=>['p'=>500,'a'=>50],'chad'=>['p'=>1000,'a'=>100],'based'=>['p'=>5000,'a'=>500]
                    ];
                    if (isset($effs[$id])) { $data['clickPower'] += $effs[$id]['p']; $data['autoClicker'] += $effs[$id]['a']; }
                } elseif ($type === 'upgrade') {
                    if (!isset($data['upgrades'][$id])) $data['upgrades'][$id] = 0;
                    $data['upgrades'][$id]++;
                    $upeffs = ['gloves'=>2,'keyboard'=>5,'mousepad'=>10,'coffee'=>25,'energy'=>50,'godhand'=>100,'clickhammer'=>500];
                    if (isset($upeffs[$id])) $data['clickPower'] += $upeffs[$id];
                }
                saveGameData($data);
                echo json_encode(['success'=>true,'score'=>$data['score'],'clickPower'=>$data['clickPower'],'autoClicker'=>$data['autoClicker']]);
            } else {
                echo json_encode(['success'=>false,'error'=>'pontos insuficiente']);
            }
            exit;
            
        case 'setTheme':
            $bg = $_POST['bg'] ?? '';
            $unit_panel = $_POST['unit_panel'] ?? '';
            $buy_panel = $_POST['buy_panel'] ?? '';
            $score_panel = $_POST['score_panel'] ?? '';
            $stats_panel = $_POST['stats_panel'] ?? '';
            $data['theme']['bg'] = $bg;
            $data['theme']['unit_panel'] = $unit_panel;
            $data['theme']['buy_panel'] = $buy_panel;
            $data['theme']['score_panel'] = $score_panel;
            $data['theme']['stats_panel'] = $stats_panel;
            saveGameData($data);
            echo json_encode(['success'=>true,'theme'=>$data['theme']]);
            exit;
            
        case 'getImages':
            $t = [
                'backgrounds' => getImages($imgDir.'bg/'),
                'unit_previews' => getImages($imgDir.'chars/'),
                'panels' => getImages($imgDir.'ui/')
            ];
            echo json_encode($t);
            exit;
            
        case 'getState':
            echo json_encode($data);
            exit;
            
        case 'autoClick':
            $data['score'] += $data['autoClicker'];
            saveGameData($data);
            echo json_encode(['score'=>$data['score'],'autoClicker'=>$data['autoClicker']]);
            exit;
    }
    exit;
}

$gameData = loadGameData();
$theme = $gameData['theme'] ?? ['bg'=>'','unit_panel'=>'','buy_panel'=>'','score_panel'=>'','stats_panel'=>''];
$bgImages = getImages($imgDir.'bg/');
$unitImages = getImages($imgDir.'chars/');
$scoreImages = getImages($imgDir.'score/');
$statsImages = getImages($imgDir.'stats/');
$panelImages = getImages($imgDir.'ui/');
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chaos Meme Clicker</title>
    <link href="https://fonts.googleapis.com/css2?family=Bangers&family=Noto+Sans+KR:wght@400;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Noto Sans KR', sans-serif;
            <?php if(!empty($theme['bg'])): ?>
            background: url('<?php echo $theme['bg']; ?>') no-repeat center center fixed;
            background-size: cover;
            <?php else: ?>
            background: linear-gradient(180deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            <?php endif; ?>
            min-height: 100vh;
            color: #fff;
        }
        
        .bg-overlay {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            pointer-events: none;
            z-index: 0;
            opacity: 0.03;
            background-image: repeating-linear-gradient(45deg, #fff 0, #fff 1px, transparent 1px, transparent 6px);
        }
        
        .container {
            position: relative;
            z-index: 1;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        
        header { text-align: center; padding: 20px 0; }
        
        h1 {
            font-family: 'Bangers', cursive;
            font-size: 3rem;
            color: #ffe66d;
            text-shadow: 3px 3px 0 #ff6b6b;
        }
        
        .score-display {
            font-family: 'Bangers', cursive;
            font-size: 2.5rem;
            text-align: center;
            margin: 20px 0;
            color: #4ecdc4;
            <?php if(!empty($theme['score_panel'])): ?>
            background: url('<?php echo $theme['score_panel']; ?>') repeat center;
            background-size: 200px;
            padding: 15px 30px;
            border-radius: 15px;
            <?php else: ?>
            background: url('images/score/default.png') repeat center;
            background-size: 200px;
            padding: 15px 30px;
            border-radius: 15px;
            <?php endif; ?>
        }
        
        .click-btn {
            display: block;
            width: 150px;
            height: 150px;
            margin: 20px auto;
            border-radius: 50%;
            border: none;
            background: linear-gradient(145deg, #ff6b6b, #c94444);
            color: #fff;
            font-size: 3rem;
            cursor: pointer;
            box-shadow: 0 8px 0 #993333, 0 15px 20px rgba(0,0,0,0.4);
            transition: all 0.1s;
        }
        
        .click-btn:active {
            transform: translateY(8px);
            box-shadow: 0 0 0 #993333, 0 5px 10px rgba(0,0,0,0.4);
        }
        
        /* 유닛 미리보기 영역 */
        .unit-preview {
            text-align: center;
            margin: 25px 0;
            padding: 15px;
            background: rgba(0,0,0,0.4);
            border-radius: 15px;
        }
        
        .unit-preview-title {
            color: #aaa;
            font-size: 0.9rem;
            margin-bottom: 12px;
        }
        
        .unit-grid {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 12px;
        }
        
        .unit-thumb {
            width: 70px;
            height: 70px;
            object-fit: contain;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.2s;
            background: rgba(255,255,255,0.1);
            padding: 5px;
        }
        
        .unit-thumb:hover {
            transform: scale(1.15);
            background: rgba(255,255,255,0.2);
        }
        
        .stats {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin: 20px 0;
            flex-wrap: wrap;
        }
        
        .stat {
            background: rgba(255,255,255,0.1);
            padding: 10px 20px;
            border-radius: 8px;
            border: 1px solid rgba(255,255,255,0.2);
            <?php if(!empty($theme['stats_panel'])): ?>
            background: url('<?php echo $theme['stats_panel']; ?>') repeat center;
            background-size: 150px;
            color: #fff;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.8);
            <?php else: ?>
            background: url('images/stats/default.png') repeat center;
            background-size: 150px;
            color: #fff;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.8);
            <?php endif; ?>
        }
        
        .chaos-meter {
            position: fixed;
            top: 10px; right: 10px;
            background: rgba(0,0,0,0.8);
            padding: 10px 15px;
            border-radius: 10px;
            border: 2px solid #9b59b6;
            z-index: 100;
        }
        
        .achievements {
            display: flex;
            justify-content: center;
            gap: 10px;
            flex-wrap: wrap;
            margin: 20px 0;
        }
        
        .achievement {
            background: linear-gradient(135deg, #ffd700, #ffaa00);
            color: #1a1a2e;
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 0.9rem;
            <?php if(!empty($theme['buy_panel'])): ?>
            background: url('<?php echo $theme['buy_panel']; ?>') repeat center;
            background-size: 100px;
            color: #ffd700;
            border: 1px solid #ffd700;
            <?php else: ?>
            background: url('images/ui/default.png') repeat center;
            background-size: 100px;
            color: #ffd700;
            border: 1px solid #ffd700;
            <?php endif; ?>
        }
        
        .shop {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-top: 30px;
        }
        
        .shop-panel {
            <?php if(!empty($theme['buy_panel'])): ?>
            background: url('<?php echo $theme['buy_panel']; ?>') repeat;
            background-size: contain;
            <?php else: ?>
            background: url('images/ui/default.png') repeat;
            background-size: contain;
            <?php endif; ?>
            border-radius: 15px;
            padding: 20px;
        }
        
        .shop-title {
            font-family: 'Bangers', cursive;
            font-size: 1.3rem;
            color: #ffe66d;
            margin-bottom: 15px;
            text-align: center;
        }
        
        .shop-item {
            display: flex;
            justify-content: space-between;
            padding: 10px;
            margin-bottom: 8px;
            background: rgba(255,255,255,0.1);
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .shop-item:hover {
            background: rgba(255,255,255,0.18);
            transform: translateX(5px);
        }
        
        .item-info { display: flex; flex-direction: column; }
        .item-name { font-weight: bold; font-size: 0.95rem; }
        .item-effect { font-size: 0.8rem; color: #aaa; }
        
        .item-right { text-align: right; }
        .item-cost { color: #ffe66d; font-weight: bold; }
        .item-count { 
            background: #4ecdc4; 
            color: #1a1a2e; 
            padding: 2px 8px; 
            border-radius: 10px; 
            font-size: 0.75rem;
            font-weight: bold;
        }
        
        /* 테마 선택 */
        .theme-bar {
            position: fixed;
            bottom: 10px;
            right: 10px;
            display: flex;
            gap: 5px;
            z-index: 100;
        }
        
        .theme-thumb {
            width: 40px;
            height: 40px;
            object-fit: cover;
            border-radius: 8px;
            cursor: pointer;
            border: 2px solid transparent;
            opacity: 0.7;
            transition: all 0.2s;
        }
        
        .theme-thumb:hover { opacity: 1; transform: scale(1.1); }
        .theme-thumb.active { border-color: #4ecdc4; opacity: 1; }
        
        .theme-label {
            font-size: 0.7rem;
            color: #888;
            text-align: center;
            margin-bottom: 5px;
        }
        
        .theme-group {
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        
        .float-text {
            position: fixed;
            pointer-events: none;
            font-family: 'Bangers', cursive;
            font-size: 1.5rem;
            color: #ffe66d !important;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.8);
            animation: floatUp 0.8s ease-out forwards;
            z-index: 1000;
        }
        
        @keyframes floatUp {
            0% { opacity: 1; transform: translateY(0); }
            100% { opacity: 0; transform: translateY(-80px); }
        }
        
        @media (max-width: 600px) {
            .shop { grid-template-columns: 1fr; }
            h1 { font-size: 2rem; }
            .score-display { font-size: 1.8rem; }
            .unit-thumb { width: 55px; height: 55px; }
        }
    </style>
</head>
<body>
    <div class="bg-overlay"></div>
    
    <div class="chaos-meter">
        <div style="color:#888;font-size:0.8rem;">CHAOS</div>
        <div style="font-family:'Bangers',cursive;font-size:1.2rem;color:#9b59b6;">
            <?php echo number_format($gameData['chaosLevel']); ?>
        </div>
    </div>
    
    <div class="container">
        <header>
            <h1>CHAOS MEME CLICKER</h1>
        </header>
        
        <div class="score-display">
            💰 <?php echo number_format($gameData['score']); ?> pts
        </div>
        
        <button class="click-btn" onclick="handleClick(event)">🖱️</button>
        
        <!-- 유닛 미리보기 -->
        <?php if(!empty($unitImages)): ?>
        <div class="unit-preview">
            <div class="unit-preview-title">👆 유닛 클릭하여 포인트 획득</div>
            <div class="unit-grid">
                <?php foreach($unitImages as $i=>$img): ?>
                <img src="<?php echo $img; ?>" class="unit-thumb" onclick="handleUnitClick(event, '<?php echo $img; ?>')">
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <div class="stats">
            <div class="stat">👆 <?php echo number_format($gameData['clickPower']); ?></div>
            <div class="stat">⚡ <?php echo number_format($gameData['autoClicker']); ?>/s</div>
            <div class="stat">🖱️ <?php echo number_format($gameData['totalClicks']); ?></div>
        </div>
        
        <?php if(!empty($gameData['achievements'])): ?>
        <div class="achievements">
            <?php foreach($gameData['achievements'] as $ach): ?>
            <div class="achievement"><?php echo $ach; ?></div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        
        <div class="shop">
            <div class="shop-panel">
                <div class="shop-title">UNIT SHOP</div>
                <?php
                $units = [
                    'mouse'=>['n'=>'Mouse','c'=>15,'p'=>1,'a'=>0],
                    'cat'=>['n'=>'Cat','c'=>100,'p'=>5,'a'=>0],
                    'doge'=>['n'=>'Doge','c'=>500,'p'=>10,'a'=>1],
                    'pepe'=>['n'=>'Pepe','c'=>2500,'p'=>25,'a'=>3],
                    'wojak'=>['n'=>'Wojak','c'=>10000,'p'=>50,'a'=>5],
                    'gigachad'=>['n'=>'GIGACHAD','c'=>50000,'p'=>100,'a'=>10],
                    'simp'=>['n'=>'Simp','c'=>200000,'p'=>200,'a'=>20],
                    'npc'=>['n'=>'NPC','c'=>1000000,'p'=>500,'a'=>50],
                    'chad'=>['n'=>'Chad','c'=>5000000,'p'=>1000,'a'=>100],
                    'based'=>['n'=>'Based','c'=>50000000,'p'=>5000,'a'=>500]
                ];
                foreach($units as $id=>$u):
                ?>
                <div class="shop-item" onclick="buyUnit('<?php echo $id; ?>',<?php echo $u['c']; ?>)">
                    <div class="item-info">
                        <div class="item-name"><?php echo $u['n']; ?></div>
                        <div class="item-effect">+<?php echo $u['p']; ?>/+<?php echo $u['a']; ?></div>
                    </div>
                    <div class="item-right">
                        <div class="item-cost"><?php echo number_format($u['c']); ?></div>
                        <div class="item-count" id="unit-<?php echo $id; ?>"><?php echo $gameData['units'][$id] ?? 0; ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="shop-panel">
                <div class="shop-title">UPGRADES</div>
                <?php
                $ups = [
                    'gloves'=>['n'=>'Gloves','c'=>50,'p'=>2],
                    'keyboard'=>['n'=>'Keyboard','c'=>300,'p'=>5],
                    'mousepad'=>['n'=>'Mousepad','c'=>1500,'p'=>10],
                    'coffee'=>['n'=>'Coffee','c'=>7500,'p'=>25],
                    'energy'=>['n'=>'Energy','c'=>50000,'p'=>50],
                    'godhand'=>['n'=>'Godhand','c'=>500000,'p'=>100],
                    'clickhammer'=>['n'=>'Hammer','c'=>5000000,'p'=>500]
                ];
                foreach($ups as $id=>$u):
                ?>
                <div class="shop-item" onclick="buyUpgrade('<?php echo $id; ?>',<?php echo $u['c']; ?>)">
                    <div class="item-info">
                        <div class="item-name"><?php echo $u['n']; ?></div>
                        <div class="item-effect">+<?php echo $u['p']; ?></div>
                    </div>
                    <div class="item-right">
                        <div class="item-cost"><?php echo number_format($u['c']); ?></div>
                        <div class="item-count" id="upgrade-<?php echo $id; ?>"><?php echo $gameData['upgrades'][$id] ?? 0; ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <!-- 테마 선택 바 -->
    <div class="theme-bar">
        <div class="theme-group">
            <div class="theme-label">배경</div>
            <div class="theme-thumb" onclick="setTheme('bg','')" style="background:linear-gradient(#1a1a2e,#0f3460)">기본</div>
            <?php foreach($bgImages as $i=>$img): ?>
            <img src="<?php echo $img; ?>" class="theme-thumb <?php echo ($theme['bg']===$img)?'active':''; ?>" onclick="setTheme('bg','<?php echo $img; ?>')">
            <?php endforeach; ?>
        </div>
        <div class="theme-group">
            <div class="theme-label">유닛</div>
            <div class="theme-thumb" onclick="setTheme('unit_panel','')">기본</div>
            <?php foreach($unitImages as $i=>$img): ?>
            <img src="<?php echo $img; ?>" class="theme-thumb <?php echo ($theme['unit_panel']===$img)?'active':''; ?>" onclick="setTheme('unit_panel','<?php echo $img; ?>')">
            <?php endforeach; ?>
        </div>
        <div class="theme-group">
            <div class="theme-label">점수</div>
            <div class="theme-thumb" onclick="setTheme('score_panel','')">기본</div>
            <?php foreach($scoreImages as $i=>$img): ?>
            <img src="<?php echo $img; ?>" class="theme-thumb <?php echo ($theme['score_panel']===$img)?'active':''; ?>" onclick="setTheme('score_panel','<?php echo $img; ?>')">
            <?php endforeach; ?>
        </div>
        <div class="theme-group">
            <div class="theme-label">스탯</div>
            <div class="theme-thumb" onclick="setTheme('stats_panel','')">기본</div>
            <?php foreach($statsImages as $i=>$img): ?>
            <img src="<?php echo $img; ?>" class="theme-thumb <?php echo ($theme['stats_panel']===$img)?'active':''; ?>" onclick="setTheme('stats_panel','<?php echo $img; ?>')">
            <?php endforeach; ?>
        </div>
        <div class="theme-group">
            <div class="theme-label">구매</div>
            <div class="theme-thumb" onclick="setTheme('buy_panel','')">기본</div>
            <?php foreach($panelImages as $i=>$img): ?>
            <img src="<?php echo $img; ?>" class="theme-thumb <?php echo ($theme['buy_panel']===$img)?'active':''; ?>" onclick="setTheme('buy_panel','<?php echo $img; ?>')">
            <?php endforeach; ?>
        </div>
    </div>
    
    <script>
        let score = <?php echo $gameData['score']; ?>;
        let power = <?php echo $gameData['clickPower']; ?>;
        let auto = <?php echo $gameData['autoClicker']; ?>;
        let chaos = <?php echo $gameData['chaosLevel']; ?>;
        
        async function handleClick(e) {
            let r = await fetch('?action=click',{method:'POST'});
            let d = await r.json();
            score = d.score; power = d.clickPower; chaos = d.chaosLevel;
            updateDisplay(d);
            showFloat(e,'+' + d.pointsEarned);
            if(chaos > 10 && Math.random() < 0.3) {
                document.body.style.transform = `rotate(${Math.random()*4-2}deg)`;
                setTimeout(()=>document.body.style.transform='',100);
            }
        }
        
        async function handleUnitClick(e, img) {
            let r = await fetch('?action=click',{method:'POST'});
            let d = await r.json();
            score = d.score; power = d.clickPower;
            updateDisplay(d);
            showFloat(e,'👆 +' + d.pointsEarned);
        }
        
        function updateDisplay(d) {
            document.querySelector('.score-display').innerHTML = '💰 ' + score.toLocaleString() + ' pts';
            document.querySelectorAll('.stat')[0].innerHTML = '👆 ' + power.toLocaleString();
            document.querySelectorAll('.stat')[1].innerHTML = '⚡ ' + auto.toLocaleString() + '/s';
            document.querySelectorAll('.stat')[2].innerHTML = '🖱️ ' + (d?.totalClicks||0).toLocaleString();
        }
        
        async function buyUnit(id,cost) {
            if(score < cost) return alert('포인트 부족!');
            let r = await fetch('?action=buy',{
                method:'POST',
                headers:{'Content-Type':'application/x-www-form-urlencoded'},
                body:`type=unit&id=${id}&cost=${cost}`
            });
            let d = await r.json();
            if(d.success) {
                score = d.score; power = d.clickPower; auto = d.autoClicker;
                let el = document.getElementById('unit-'+id);
                if(el) el.textContent = parseInt(el.textContent)+1;
                updateDisplay(d);
            }
        }
        
        async function buyUpgrade(id,cost) {
            if(score < cost) return alert('포인트 부족!');
            let r = await fetch('?action=buy',{
                method:'POST',
                headers:{'Content-Type':'application/x-www-form-urlencoded'},
                body:`type=upgrade&id=${id}&cost=${cost}`
            });
            let d = await r.json();
            if(d.success) {
                score = d.score; power = d.clickPower;
                let el = document.getElementById('upgrade-'+id);
                if(el) el.textContent = parseInt(el.textContent)+1;
                updateDisplay(d);
            }
        }
        
        async function setTheme(type,value) {
            let r = await fetch('?action=setTheme',{
                method:'POST',
                headers:{'Content-Type':'application/x-www-form-urlencoded'},
                body:`${type}=${encodeURIComponent(value)}`
            });
            let d = await r.json();
            if(d.success) location.reload();
        }
        
        function showFloat(e,txt) {
            let el = document.createElement('div');
            el.className = 'float-text';
            el.textContent = txt;
            el.style.left = (e.clientX+(Math.random()-0.5)*80)+'px';
            el.style.top = (e.clientY-30)+'px';
            document.body.appendChild(el);
            setTimeout(()=>el.remove(),800);
        }
        
        setInterval(async()=>{
            if(auto>0){
                let r = await fetch('?action=autoClick');
                let d = await r.json();
                score = d.score;
                document.querySelector('.score-display').innerHTML = '💰 ' + score.toLocaleString() + ' pts';
            }
        },1000);
        
        setInterval(async()=>{
            let r = await fetch('?action=getState');
            let d = await r.json();
            score = d.score; power = d.clickPower; auto = d.autoClicker; chaos = d.chaosLevel;
            document.querySelector('.score-display').innerHTML = '💰 ' + score.toLocaleString() + ' pts';
            document.querySelectorAll('.stat')[0].innerHTML = '👆 ' + power.toLocaleString();
            document.querySelectorAll('.stat')[1].innerHTML = '⚡ ' + auto.toLocaleString() + '/s';
            document.querySelectorAll('.stat')[2].innerHTML = '🖱️ ' + (d.totalClicks||0).toLocaleString();
        },5000);
    </script>
</body>
</html>