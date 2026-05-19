(() => {
    const root = document.querySelector('.score-entry');
    if (!root) return;
    const matchId = root.dataset.matchId;
    const baseUrl = root.dataset.baseUrl || '';

    async function poll() {
        try {
            const response = await fetch(`${baseUrl}/api/match-status.php?match_id=${encodeURIComponent(matchId)}`, {
                cache: 'no-store'
            });
            const data = await response.json();
            if (!data.ok) return;
            document.getElementById('p1Score').textContent = data.scores.p1;
            document.getElementById('p2Score').textContent = data.scores.p2;
            if (data.match.status === 'completed') {
                document.getElementById('matchComplete').classList.remove('d-none');
                document.getElementById('matchComplete').textContent = 'Match Complete.';
            }
        } catch (error) {
            console.warn('Live update failed', error);
        }
    }

    setInterval(poll, 10000);
})();
