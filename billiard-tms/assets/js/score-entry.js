(() => {
    const root = document.querySelector('.score-entry');
    if (!root) return;

    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const baseUrl = root.dataset.baseUrl || '';
    const matchId = root.dataset.matchId;
    const playerIds = { 1: root.dataset.player1Id, 2: root.dataset.player2Id };
    const raceTo = Number(root.dataset.raceTo);
    const fouls = { 1: 0, 2: 0 };
    const p1Score = document.getElementById('p1Score');
    const p2Score = document.getElementById('p2Score');
    const completeBox = document.getElementById('matchComplete');

    function notify(message, type = 'info') {
        if (window.BilliardTms && typeof window.BilliardTms.notify === 'function') {
            window.BilliardTms.notify(message, type);
            return;
        }
        alert(message);
    }

    async function confirmAction(message) {
        if (window.BilliardTms && typeof window.BilliardTms.confirm === 'function') {
            return await window.BilliardTms.confirm(message);
        }
        return confirm(message);
    }

    async function postScore(action, extra = {}) {
        const body = new URLSearchParams({
            ajax: '1',
            csrf_token: csrf,
            action,
            match_id: matchId,
            fouls_p1: fouls[1],
            fouls_p2: fouls[2],
            ...extra
        });
        const response = await fetch(`${baseUrl}/scorekeeper/live-score.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body
        });
        return response.json();
    }

    function setScores(scores) {
        p1Score.textContent = scores.p1;
        p2Score.textContent = scores.p2;
        if (Number(scores.p1) >= raceTo || Number(scores.p2) >= raceTo) {
            completeBox.classList.remove('d-none');
        }
    }

    function resetFouls() {
        fouls[1] = 0;
        fouls[2] = 0;
        document.getElementById('foulsP1').textContent = '0';
        document.getElementById('foulsP2').textContent = '0';
    }

    async function awardRack(playerNumber) {
        const result = await postScore('add_rack', { winner_id: playerIds[playerNumber] });
        if (result.ok) {
            setScores(result.scores);
            resetFouls();
        } else {
            notify(result.message || 'Score could not be saved.', 'danger');
        }
    }

    document.querySelectorAll('.rack-win').forEach((button) => {
        button.addEventListener('click', () => awardRack(button.dataset.player));
    });

    document.querySelectorAll('.foul-btn').forEach((button) => {
        button.addEventListener('click', () => {
            const player = button.dataset.player;
            fouls[player] += 1;
            document.getElementById(player === '1' ? 'foulsP1' : 'foulsP2').textContent = fouls[player];
            if (fouls[player] >= 3) {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('foulModal')).show();
                awardRack(player === '1' ? '2' : '1');
            }
        });
    });

    document.querySelectorAll('.confirm-winner').forEach((button) => {
        button.addEventListener('click', async () => {
            if (!await confirmAction('Confirm this match winner?')) return;
            const result = await postScore('complete', { winner_id: playerIds[button.dataset.player] });
            if (result.ok) {
                completeBox.textContent = 'Match Complete. Bracket advanced.';
                document.querySelectorAll('.tap-btn, .confirm-winner').forEach((btn) => btn.disabled = true);
                const winnerName = button.textContent.replace(/^Confirm\s+/, '').trim();
                const winnerNode = document.getElementById('matchWinnerName');
                if (winnerNode) winnerNode.textContent = winnerName;
                bootstrap.Modal.getOrCreateInstance(document.getElementById('matchCompleteModal')).show();
            } else {
                notify(result.message || 'Winner could not be confirmed.', 'danger');
            }
        });
    });
})();
