// public/assets/js/friends.js

document.addEventListener('DOMContentLoaded', function() {
    // loadFriendLists(); // Laden wordt nu getriggerd via openTab in app.js
    
    // Zoekbalk event listener
    const searchInput = document.getElementById('friendSearchInput');
    if (searchInput) {
        let timeout = null;
        searchInput.addEventListener('input', function() {
            clearTimeout(timeout);
            timeout = setTimeout(() => searchUsers(this.value), 500); // Wacht 500ms na typen
        });
    }
});

// 1. Zoeken naar gebruikers
async function searchUsers(query) {
    const resultDiv = document.getElementById('friendSearchResults'); // Moeten we zo toevoegen in modal
    if (!query || query.length < 2) {
        if(resultDiv) resultDiv.innerHTML = '';
        return;
    }

    const response = await fetch(`${APP_URL}/friends/search?q=${encodeURIComponent(query)}`);
    const users = await response.json();

    let html = '';
    if (users.length === 0) {
        html = '<div style="padding:10px; color:#888;">Geen gebruikers gevonden.</div>';
    } else {
        users.forEach(user => {
            html += `
                <div style="display:flex; justify-content:space-between; align-items:center; padding:10px; border-bottom:1px solid #eee;">
                    <div style="display:flex; align-items:center; gap:10px;">
                        <img src="${APP_URL}/assets/uploads/users/${user.avatar_path}" style="width:30px; height:30px; border-radius:50%; object-fit:cover;">
                        <span>${user.username}</span>
                    </div>
                    <button class="btn btn-primary" style="padding:5px 10px; font-size:0.8rem;" onclick="sendFriendRequest(${user.id})">
                        <i class="fa-solid fa-user-plus"></i> Toevoegen
                    </button>
                </div>
            `;
        });
    }
    if(resultDiv) resultDiv.innerHTML = html;
}

// 2. Verzoek versturen
async function sendFriendRequest(userId) {
    await fetch(`${APP_URL}/friends/add`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ 
            user_id: userId,
            csrf_token: typeof CSRF_TOKEN !== 'undefined' ? CSRF_TOKEN : '' // NIEUW
        })
    });
    alert('Verzoek verzonden!');
    document.getElementById('friendSearchResults').innerHTML = ''; // Wis zoekresultaten
    document.getElementById('friendSearchInput').value = '';
}

// 3. Lijsten laden (Pending & Huidige vrienden)
async function loadFriendLists() {
    const response = await fetch(`${APP_URL}/friends/list`);
    const data = await response.json();

    // Pending Renderen (Verzoeken aan JOU)
    const pendingDiv = document.getElementById('pendingRequestsList');
    if (pendingDiv) {
        if (data.pending.length === 0) {
            pendingDiv.innerHTML = '<p style="color:#ccc; font-style:italic;">Geen openstaande verzoeken.</p>';
        } else {
            let html = '';
            data.pending.forEach(req => {
                html += `
                    <div style="display:flex; justify-content:space-between; align-items:center; padding:10px; background:#f9f9f9; margin-bottom:5px; border-radius:5px;">
                        <span>${req.username} wil vrienden worden.</span>
                        <div>
                            <button class="btn btn-primary" style="padding:5px 10px;" onclick="acceptRequest(${req.id})">Accepteren</button>
                            <button class="btn" style="background:#ddd; color:#333; padding:5px 10px;" onclick="deleteRequest(${req.id}, 'Geweigerd')">Weigeren</button>
                        </div>
                    </div>
                `;
            });
            pendingDiv.innerHTML = html;
        }
    }

    // Friends Renderen
    const friendsDiv = document.getElementById('myFriendsList');
    if (friendsDiv) {
        if (data.friends.length === 0) {
            friendsDiv.innerHTML = '<p style="color:#ccc; font-style:italic;">Je hebt nog geen vrienden.</p>';
        } else {
            let html = '';
            data.friends.forEach(friend => {
                html += `
                    <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; padding:10px; border-bottom:1px solid #eee;">
                        <div style="display:flex; align-items:center; gap:10px;">
                            <img src="${APP_URL}/assets/uploads/users/${friend.avatar_path}" style="width:30px; height:30px; border-radius:50%; object-fit:cover;">
                            <strong>${friend.username}</strong>
                        </div>
                        <button class="btn" style="background:#ddd; color:#dc3545; padding:5px 10px; font-size:0.8rem;" onclick="deleteRequest(${friend.id}, 'Vriend Verwijderd')">Verwijderen</button>
                    </div>
                `;
            });
            friendsDiv.innerHTML = html;
        }
    }
}

// 4. Accepteren
async function acceptRequest(requestId) {
    await fetch(`${APP_URL}/friends/accept`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ 
            request_id: requestId,
            csrf_token: typeof CSRF_TOKEN !== 'undefined' ? CSRF_TOKEN : '' // NIEUW
        })
    });
    loadFriendLists(); // Ververs de lijst
}

// 5. NIEUW: Verzoek Intrekken / Weigeren
async function deleteRequest(requestId, action) {
     if (!confirm(`Weet je zeker dat je dit verzoek/vriendschap wilt ${action.toLowerCase()}?`)) {
        return;
    }
    
    // We gebruiken de DELETE route om de friendship te verbreken
    await fetch(`${APP_URL}/friends/delete`, {
        method: 'POST', // POST om data mee te sturen en CSRF te valideren
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ 
            request_id: requestId,
            csrf_token: typeof CSRF_TOKEN !== 'undefined' ? CSRF_TOKEN : '' // NIEUW
        })
    });
    alert(action + '!');
    loadFriendLists(); // Ververs de lijst
}