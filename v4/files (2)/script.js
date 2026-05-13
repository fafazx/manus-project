
let players = playersData || [];
let courts  = courtsData  || [];
let selectedPlayersForManual = [];
let pendingCourtNumber = null;   // court number chosen in the modal

document.addEventListener('DOMContentLoaded', function() {
    renderPlayerRack();
    renderCourts();
    renderManualSection();
    document.getElementById('startQueueBtn').addEventListener('click', startAutoQueue);
    document.getElementById('clearAllBtn').addEventListener('click', clearAllCourtsPrompt);
});

// ── HELPERS ──────────────────────────────────────────────
function getDuprLabel(dupr) {
    const d = parseFloat(dupr);
    if (d <= 2.5) return 'Beginner';
    if (d <= 3.5) return 'Intermediate';
    if (d <= 4.5) return 'Advanced';
    return 'Pro';
}

function getUsedCourtNumbers() {
    return courts.map(function(c){ return c.courtNumber; });
}

function getNextFreeCourtNumber() {
    const used = getUsedCourtNumbers();
    let n = 1;
    while (used.indexOf(n) !== -1) n++;
    return n;
}

// ── PLAYER RACK ──────────────────────────────────────────
function renderPlayerRack() {
    const rack = document.getElementById('playerRack');
    if (!rack) return;

    const waiting = players.filter(function(p){ return p.status === 'Waiting'; });
    const playing = players.filter(function(p){ return p.status === 'Playing'; }).length;

    var sub = document.getElementById('rackSubtitle');
    if (sub) sub.textContent = waiting.length + ' waiting \u2022 ' + playing + ' playing';

    if (waiting.length === 0) {
        rack.innerHTML = '<div class="empty-state">No players waiting</div>';
        return;
    }

    rack.innerHTML = '<div class="rack-group-label">WAITING (' + waiting.length + ')</div>' +
        waiting.map(function(player) {
            var sel = selectedPlayersForManual.indexOf(player.id) !== -1;
            return '<div class="player-card ' + (sel ? 'selected' : '') + '" onclick="handlePlayerCardClick(\'' + player.id + '\')">' +
                '<div class="player-card-top">' +
                    '<div>' +
                        '<div class="player-name">' + player.name + '</div>' +
                        '<div class="player-sub">' + getDuprLabel(player.dupr) + '</div>' +
                    '</div>' +
                    '<span class="player-badge waiting">Waiting</span>' +
                '</div>' +
                '<div class="player-actions">' +
                    '<button class="btn-action edit"   onclick="editPlayer(\''   + player.id + '\', event)">&#9999; Edit</button>' +
                    '<button class="btn-action delete" onclick="deletePlayer(\'' + player.id + '\', event)">&#128465; Delete</button>' +
                '</div>' +
            '</div>';
        }).join('');
}

function handlePlayerCardClick(playerId) {
    var idx = selectedPlayersForManual.indexOf(playerId);
    if (idx !== -1) {
        selectedPlayersForManual.splice(idx, 1);
    } else {
        if (selectedPlayersForManual.length >= 4) {
            var mc = document.getElementById('manualContainer');
            if (mc) { mc.style.outline = '2px solid #ef4444'; setTimeout(function(){ mc.style.outline = ''; }, 600); }
            return;
        }
        selectedPlayersForManual.push(playerId);
    }
    renderPlayerRack();
    renderManualSection();
}

function deletePlayer(playerId, event) {
    event.stopPropagation();
    if (confirm('Delete this player? Active courts they are in will also be removed.')) {
        var card = event.target.closest('.player-card');
        if (card) { card.style.opacity = '0.4'; card.style.pointerEvents = 'none'; }
        setTimeout(function(){ window.location.href = 'index.php?action=delete&id=' + playerId; }, 300);
    }
}

function editPlayer(playerId, event) {
    event.stopPropagation();
    window.location.href = 'editplayer.php?id=' + playerId;
}

// ── ACTIVE COURTS ─────────────────────────────────────────
function renderCourts() {
    var container = document.getElementById('courtsContainer');
    if (!container) return;

    var sub = document.getElementById('courtsSubtitle');
    if (sub) sub.textContent = courts.length + ' courts in play';

    if (courts.length === 0) {
        container.innerHTML = '<div class="empty-state">No active courts</div>';
        return;
    }

    // Sort by courtNumber for display
    var sorted = courts.slice().sort(function(a,b){ return a.courtNumber - b.courtNumber; });

    container.innerHTML = sorted.map(function(court) {
        var t1 = court.team1.map(function(id){ return players.find(function(p){ return p.id === id; }); }).filter(Boolean);
        var t2 = court.team2.map(function(id){ return players.find(function(p){ return p.id === id; }); }).filter(Boolean);

        function playerRow(p) {
            return '<div class="team-player">' + p.name + ' <span style="opacity:.45">(' + p.dupr + ')</span></div>';
        }

        return '<div class="court">' +
            '<div class="court-title">Court ' + court.courtNumber + '</div>' +
            '<div class="court-teams">' +
                '<div class="team team-a">' +
                    '<div class="team-label">TEAM A</div>' +
                    '<div class="team-players">' + (t1.length ? t1.map(playerRow).join('') : '<div class="team-player" style="opacity:.3">Empty</div>') + '</div>' +
                '</div>' +
                '<div class="team team-b">' +
                    '<div class="team-label">TEAM B</div>' +
                    '<div class="team-players">' + (t2.length ? t2.map(playerRow).join('') : '<div class="team-player" style="opacity:.3">Empty</div>') + '</div>' +
                '</div>' +
            '</div>' +
            '<div class="court-action">' +
                '<button class="btn-finish" onclick="finishGame(\'' + court.id + '\')">Finish Game</button>' +
            '</div>' +
        '</div>';
    }).join('');
}

function finishGame(courtId) {
    if (!confirm('End this game and return players to waiting?')) return;
    fetch('index.php?api=finishCourt', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ courtId: courtId })
    })
    .then(function(r){ return r.json(); })
    .then(function(data) {
        if (data.success) {
            courts = courts.filter(function(c){ return c.id !== courtId; });
            players.forEach(function(p) {
                if (p.courtId === courtId) {
                    p.status = 'Waiting'; p.inCourt = false; p.courtId = null; p.teamNumber = null;
                }
            });
            renderPlayerRack(); renderCourts(); renderManualSection();
        } else { alert('Error: ' + data.message); }
    })
    .catch(function(){ alert('Error finishing game.'); });
}

// ── MANUAL SECTION ────────────────────────────────────────
function renderManualSection() {
    var container = document.getElementById('manualContainer');
    if (!container) return;

    var sel = selectedPlayersForManual;
    var hasSel = sel.length > 0;
    var canAssign = sel.length === 4;

    function makeSlot(index, isTeamB) {
        var pid    = sel[index] !== undefined ? sel[index] : null;
        var player = pid ? players.find(function(p){ return p.id === pid; }) : null;
        var cls    = 'manual-team-slot' + (isTeamB ? ' team-b-slot' : '') + (player ? ' filled' : '');
        var click  = player ? 'onclick="removeFromSlot(' + index + ')" title="Click to remove"' : '';
        return '<div class="' + cls + '" ' + click + '>' + (player ? player.name : 'No players assigned') + '</div>';
    }

    var teamInfo = '';
    if (hasSel) {
        var teamANames = [0,1].map(function(i){ var pid = sel[i]; return pid ? (players.find(function(p){ return p.id===pid; })||{name:'?'}).name : null; }).filter(Boolean);
        var teamBNames = [2,3].map(function(i){ var pid = sel[i]; return pid ? (players.find(function(p){ return p.id===pid; })||{name:'?'}).name : null; }).filter(Boolean);
    }

    var actionBar = hasSel
        ? '<div class="manual-actions">' +
              '<button class="btn-assign" onclick="openCourtModal()" ' + (canAssign ? '' : 'disabled') + '>' +
                  (canAssign ? 'Add Court &rarr;' : 'Select ' + (4 - sel.length) + ' more player' + (4 - sel.length !== 1 ? 's' : '')) +
              '</button>' +
              '<button class="btn-clear-manual" onclick="clearManualSelection()">Clear</button>' +
          '</div>'
        : '<p style="font-size:12px;color:#555;margin-top:12px;text-align:center">Click players in the rack to select them</p>';

    container.innerHTML =
        '<div class="manual-court">' +
            '<div class="manual-court-title">Selection ' +
                (hasSel ? '<span style="font-size:11px;color:#888;font-weight:400">(' + sel.length + '/4)</span>' : '') +
            '</div>' +
            '<div class="manual-team-label">TEAM A</div>' +
            makeSlot(0, false) + makeSlot(1, false) +
            '<div class="manual-team-label" style="margin-top:8px">TEAM B</div>' +
            makeSlot(2, true)  + makeSlot(3, true)  +
            actionBar +
        '</div>';
}

function removeFromSlot(index) {
    selectedPlayersForManual.splice(index, 1);
    renderPlayerRack();
    renderManualSection();
}

function clearManualSelection() {
    selectedPlayersForManual = [];
    renderPlayerRack();
    renderManualSection();
}

// ── ADD COURT MODAL ───────────────────────────────────────
function openCourtModal() {
    if (selectedPlayersForManual.length !== 4) {
        alert('Select exactly 4 players first.');
        return;
    }

    pendingCourtNumber = null;
    var used = getUsedCourtNumbers();

    // Show numbers 1–10 (or more); grey out used ones
    var maxNum = Math.max(10, Math.max.apply(null, used.concat([0])) + 2);
    var picker = document.getElementById('courtPicker');
    var html   = '';
    for (var n = 1; n <= maxNum; n++) {
        var isUsed = used.indexOf(n) !== -1;
        html += '<button class="court-num-btn' + (isUsed ? ' used' : '') + '" ' +
                    (isUsed ? 'disabled title="Already active"' : 'onclick="selectCourtNumber(' + n + ')"') +
                    ' id="courtNumBtn' + n + '">' +
                    n + (isUsed ? '<span class="num-used-label">In use</span>' : '') +
                '</button>';
    }
    picker.innerHTML = html;

    document.getElementById('modalAssignBtn').disabled = true;
    document.getElementById('courtModal').style.display = 'flex';
}

function selectCourtNumber(n) {
    pendingCourtNumber = n;

    // Highlight selected
    var btns = document.querySelectorAll('.court-num-btn');
    for (var i = 0; i < btns.length; i++) btns[i].classList.remove('active');
    var btn = document.getElementById('courtNumBtn' + n);
    if (btn) btn.classList.add('active');

    document.getElementById('modalAssignBtn').disabled = false;
}

function closeCourtModal() {
    document.getElementById('courtModal').style.display = 'none';
    pendingCourtNumber = null;
}

function confirmCourtAssign() {
    if (!pendingCourtNumber || selectedPlayersForManual.length !== 4) return;

    var team1 = [selectedPlayersForManual[0], selectedPlayersForManual[1]];
    var team2 = [selectedPlayersForManual[2], selectedPlayersForManual[3]];

    fetch('index.php?api=createCourt', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ team1: team1, team2: team2, courtNumber: pendingCourtNumber })
    })
    .then(function(r){ return r.json(); })
    .then(function(data) {
        if (data.success) {
            var newCourt = {
                id: data.courtId,
                courtNumber: data.courtNumber,
                team1: team1,
                team2: team2,
                createdAt: new Date().toISOString()
            };
            selectedPlayersForManual.forEach(function(pid) {
                var p = players.find(function(p){ return p.id === pid; });
                if (p) { p.status = 'Playing'; p.inCourt = true; p.courtId = data.courtId; }
            });
            courts.push(newCourt);
            selectedPlayersForManual = [];
            closeCourtModal();
            renderPlayerRack(); renderCourts(); renderManualSection();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(function(){ alert('Error creating court.'); });
}

// Close modal when clicking outside
document.addEventListener('click', function(e) {
    var modal = document.getElementById('courtModal');
    if (modal && e.target === modal) closeCourtModal();
});

// ── AUTO QUEUE ────────────────────────────────────────────
function startAutoQueue() {
    var waiting = players.filter(function(p){ return p.status === 'Waiting'; });
    if (waiting.length < 4) {
        alert('Need at least 4 waiting players. Currently ' + waiting.length + ' waiting.');
        return;
    }

    var balanced = balanceTeamsByDUPR(waiting.slice(0, 4));
    var nextNum  = getNextFreeCourtNumber();

    fetch('index.php?api=createCourt', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ team1: balanced.team1, team2: balanced.team2, courtNumber: nextNum })
    })
    .then(function(r){ return r.json(); })
    .then(function(data) {
        if (data.success) {
            var newCourt = {
                id: data.courtId,
                courtNumber: data.courtNumber,
                team1: balanced.team1,
                team2: balanced.team2,
                createdAt: new Date().toISOString()
            };
            balanced.team1.concat(balanced.team2).forEach(function(pid) {
                var p = players.find(function(p){ return p.id === pid; });
                if (p) { p.status = 'Playing'; p.inCourt = true; p.courtId = data.courtId; }
            });
            courts.push(newCourt);
            renderPlayerRack(); renderCourts(); renderManualSection();
        } else { alert('Error: ' + data.message); }
    })
    .catch(function(){ alert('Error creating court.'); });
}

function balanceTeamsByDUPR(sel) {
    var s = sel.slice().sort(function(a,b){ return b.dupr - a.dupr; });
    return { team1: [s[0].id, s[3].id], team2: [s[1].id, s[2].id] };
}

// ── CLEAR ALL ─────────────────────────────────────────────
function clearAllCourtsPrompt() {
    if (courts.length === 0) { alert('No active courts to clear.'); return; }
    if (!confirm('Clear all active courts and return all players to waiting?')) return;

    Promise.all(courts.map(function(court) {
        return fetch('index.php?api=finishCourt', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ courtId: court.id })
        }).then(function(r){ return r.json(); });
    })).then(function() {
        players.forEach(function(p) {
            if (p.status === 'Playing') {
                p.status = 'Waiting'; p.inCourt = false; p.courtId = null; p.teamNumber = null;
            }
        });
        courts = [];
        selectedPlayersForManual = [];
        renderPlayerRack(); renderCourts(); renderManualSection();
    });
}
