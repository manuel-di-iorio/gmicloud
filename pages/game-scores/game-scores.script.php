<script>
var csrfToken = '<?= csrf_token() ?>';
/* MODALS */
let modalSelectedScore;

/* BATCH SELECTION */
document.addEventListener('change', function(e) {
  if (e.target.name === 'selected_ids[]') {
    updateDeleteSelectedButton();
  }
});

function updateDeleteSelectedButton() {
  var checked = document.querySelectorAll('input[name="selected_ids[]"]:checked');
  var btn = document.getElementById('btn-delete-selected-wrapper');
  if (checked.length > 0) {
    btn.style.display = 'inline';
  } else {
    btn.style.display = 'none';
  }
}

function getSelectedScoreIds() {
  var checked = document.querySelectorAll('input[name="selected_ids[]"]:checked');
  var ids = [];
  for (var i = 0; i < checked.length; i++) {
    ids.push(parseInt(checked[i].value));
  }
  return ids;
}

function deleteSelectedScores() {
  var ids = getSelectedScoreIds();
  if (ids.length === 0) return;

  fetch('/games/<?= $game["game_id"]; ?>/scores/delete-batch', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
    body: JSON.stringify({
      score_ids: ids,
      game_id: <?= $game["game_id"]; ?>,
      leaderboard_id: <?= $leaderboardId; ?>
    })
  })
  .then(function(r) { return r.json(); })
  .then(function(data) {
    if (data.success) {
      location.reload();
    } else {
      alert(<?= json_encode(__('scores_script_error_prefix')) ?> + (data.error || <?= json_encode(__('scores_script_error_fallback')) ?>));
    }
  })
  .catch(function() {
    alert(<?= json_encode(__('scores_script_network_error')) ?>);
  });
}

function onDeleteSelectedScoresModalOpen() {
  var ids = getSelectedScoreIds();
  document.getElementById('modal-delete-selected-scores__count').textContent = ids.length;
}

// MODAL: Delete score
const modalDivScorePlayerName = document.getElementById('modal-delete-score__player-name');

function onDeleteScoreModalOpen({ scoreId, playerName }) {
  modalSelectedScore = scoreId;
  modalDivScorePlayerName.innerHTML = playerName;
}

function onDeleteScoreModalClose() {
  modalDivScorePlayerName.innerHTML = "";
}

function deleteScore() {
  fetch("/games/<?= $game["game_id"]; ?>/scores/" + encodeURIComponent(modalSelectedScore), {
    method: "POST",
    headers: {"Content-Type": "application/x-www-form-urlencoded"},
    body: "id=" + encodeURIComponent(modalSelectedScore) + "&game=<?= $game["game_id"]; ?>&leaderboard_id=<?= $leaderboardId; ?>&csrf_token=" + encodeURIComponent(csrfToken)
  }).then(function() { location.reload(); });
}

// MODAL: Clear scores
function clearScores() {
  fetch("/games/<?= $game["game_id"]; ?>/scores/clear", {
    method: "POST",
    headers: {"Content-Type": "application/x-www-form-urlencoded"},
    body: "id=<?= $game["game_id"]; ?>&leaderboard_id=<?= $leaderboardId; ?>&csrf_token=" + encodeURIComponent(csrfToken)
  }).then(function() { location.reload(); });
}

// MODAL: Delete leaderboard
function deleteLeaderboard() {
  fetch("/games/<?= $game["game_id"]; ?>/leaderboards/<?= $leaderboardId; ?>/delete", {
    method: "POST",
    headers: {"Content-Type": "application/x-www-form-urlencoded"},
    body: "leaderboard_id=<?= $leaderboardId; ?>&game_id=<?= $game["game_id"]; ?>&csrf_token=" + encodeURIComponent(csrfToken)
  }).then(function() { location.href = "/games/<?= $game["game_id"]; ?>/leaderboards"; });
}

// MODAL: Ban Player
const modalDivBanPlayerName = document.getElementById('modal-ban-player__player-name');

function onBanPlayerModalOpen({ scoreId, playerName }) {
  modalSelectedScore = scoreId;
  modalDivBanPlayerName.innerHTML = playerName;
}

function onBanPlayerModalClose() {
  modalDivBanPlayerName.innerHTML = "";
}

function banPlayer() {
  fetch("/games/<?= $game["game_id"]; ?>/scores/" + encodeURIComponent(modalSelectedScore) + "/ban-player", {
    method: "POST",
    headers: {"Content-Type": "application/x-www-form-urlencoded"},
    body: "id=" + encodeURIComponent(modalSelectedScore) + "&game=<?= $game["game_id"]; ?>&leaderboard_id=<?= $leaderboardId; ?>&csrf_token=" + encodeURIComponent(csrfToken)
  }).then(function() { location.reload(); });
}

// MODAL: Ban Player
const modalDivViewScoreData_playerName = document.getElementById('modal-view-score-data__player-name');
const modalDivViewScoreData_data = document.getElementById('modal-view-score-data__data');

function onViewScoreDataModalOpen({ playerName, data }) {
  // modalSelectedScore = scoreId;
  modalDivViewScoreData_playerName.innerHTML = playerName;
  modalDivViewScoreData_data.value = atob(data);
}


/* Add score */
document.getElementById("form-add-score").addEventListener("submit", function() {
  var btn = this.querySelector('button[type="submit"]');
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> ' + <?= json_encode(__('scores_script_sending')) ?>;
});

function resetInsertScoreForm() {
  document.getElementById("form-add-score").reset();
}

/* Edit score */
let modalEditScoreId;

function onEditScoreModalOpen({ scoreId, score, tags, country, env, data }) {
  modalEditScoreId = scoreId;
  document.getElementById('input-edit-score__score').value   = score;
  document.getElementById('input-edit-score__tags').value    = tags    ? atob(tags)    : '';
  document.getElementById('input-edit-score__country').value = country ? atob(country) : '';
  document.getElementById('input-edit-score__env').value     = env;
  document.getElementById('input-edit-score__data').value    = data    ? atob(data)    : '';
}

function editScore() {
  var score   = document.getElementById('input-edit-score__score').value;
  var tags    = document.getElementById('input-edit-score__tags').value;
  var data    = document.getElementById('input-edit-score__data').value;
  var country = document.getElementById('input-edit-score__country').value;
  var env     = document.getElementById('input-edit-score__env').value;

  fetch('/games/<?= $game["game_id"]; ?>/scores/' + encodeURIComponent(modalEditScoreId) + '/edit', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'score_id='     + encodeURIComponent(modalEditScoreId)
        + '&game_id=<?= $game["game_id"]; ?>'
        + '&leaderboard_id=<?= $leaderboardId; ?>'
        + '&score='       + encodeURIComponent(score)
        + '&tags='        + encodeURIComponent(tags)
        + '&data='        + encodeURIComponent(data)
        + '&country='     + encodeURIComponent(country)
        + '&env='         + encodeURIComponent(env)
        + '&csrf_token='  + encodeURIComponent(csrfToken)
  }).then(function(r) { return r.json(); })
  .then(function(resp) {
    if (resp.success) {
      location.reload();
    } else {
      alert(<?= json_encode(__('scores_script_error_prefix')) ?> + (resp.error || <?= json_encode(__('scores_script_error_fallback')) ?>));
    }
  }).catch(function() {
    alert(<?= json_encode(__('scores_script_network_error')) ?>);
  });
}
</script>
