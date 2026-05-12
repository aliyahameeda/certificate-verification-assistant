document.addEventListener('click', function(e) {
    if (e.target.classList.contains('btn-calc')) {

        const btn = e.target;
        const taskId = btn.dataset.taskId;

        fetch('../officer/calculate-distance.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: `task_id=${taskId}`
        })
        .then(res => res.json())
        .then(data => {
            if (data.ok) {
                document.getElementById('result-' + taskId).innerHTML =
                    "Distance: " + data.distance_km + " km<br>Cost: ₹" + data.cost;
            } else {
                alert(data.message);
            }
        })
        .catch(() => {
            alert('Network error');
        });
    }
});
