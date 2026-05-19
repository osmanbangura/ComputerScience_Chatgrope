// assest/js/chat.js

let currentChannelId = null;
let pollingInterval = null;
let lastMessageCount = null; 
let notificationSound = new Audio('assest/audio/ping.mp3');

document.addEventListener("DOMContentLoaded", function () {
    const channelLinks = document.querySelectorAll(".channel-link");
    
    channelLinks.forEach(link => {
        link.addEventListener("click", function (e) {
            e.preventDefault();
            
            document.querySelectorAll(".channel-link").forEach(l => l.classList.remove("active"));
            this.classList.add("active");
            
            const channelId = this.getAttribute("data-channel-id");
            const channelName = this.getAttribute("data-channel-name");
            
            switchChannel(channelId, channelName);
        });
    });

    // Auto-load the first active channel on launch
    const defaultChannel = document.querySelector(".channel-link.active");
    if (defaultChannel) {
        const id = defaultChannel.getAttribute("data-channel-id");
        const name = defaultChannel.getAttribute("data-channel-name");
        switchChannel(id, name);
    }

    // Securely bind the Form Submission Engine
    const chatForm = document.getElementById("chat-form");
    if (chatForm) {
        chatForm.addEventListener("submit", function (e) {
            e.preventDefault();
            submitUserMessage();
        });
    }

    // --- ATTACHMENT SYSTEM INITIALIZATION ---
    const btnAttach = document.getElementById("btn-attach");
    const fileInput = document.getElementById("file-input");

    if (btnAttach && fileInput) {
        // Clicking our paperclip button triggers the hidden file selector window
        btnAttach.addEventListener("click", function (e) {
            e.preventDefault();
            fileInput.click();
        });

        // Activates immediately after a user picks a file out of their file manager
        fileInput.addEventListener("change", function () {
            if (this.files.length > 0) {
                handleFileUpload(this.files[0]);
            }
        });
    }
});

function switchChannel(id, name) {
    currentChannelId = id;
    
    // Reset message counter tracking so we don't trigger false notifications during a channel change
    lastMessageCount = null;
    
    const titleElem = document.getElementById("active-channel-title");
    if (titleElem) titleElem.textContent = name;
    
    const chatWindow = document.getElementById("chat-window");
    if (chatWindow) {
        chatWindow.innerHTML = `
            <div class="text-center text-muted my-5 py-5">
                <div class="spinner-border text-theme spinner-border-sm mb-2" role="status"></div>
                <p class="small mb-0 text-secondary">Loading incoming room updates...</p>
            </div>
        `;
    }
    
    loadMessages();
    
    clearInterval(pollingInterval);
    pollingInterval = setInterval(loadMessages, 3000);
}

function loadMessages() {
    if (!currentChannelId) return;

    fetch(`api/fetch_messages.php?channel_id=${currentChannelId}`)
        .then(response => {
            if (!response.ok) throw new Error(`HTTP network error status: ${response.status}`);
            return response.json();
        })
        .then(messages => {
            const chatWindow = document.getElementById("chat-window");
            if (!chatWindow) return;
            
            if (!Array.isArray(messages)) {
                console.error("Server returned an invalid format:", messages);
                return;
            }

            if (messages.length === 0) {
                chatWindow.innerHTML = `
                    <div class="text-center text-muted my-5 py-5">
                        <i class="bi bi-chat-dots fs-2 opacity-20"></i>
                        <p class="small mt-2 mb-0">This channel is quiet. Start the conversation!</p>
                    </div>`;
                lastMessageCount = 0; // Sync counter state
                return;
            }
            
            // --- INCOMING MESSAGE SYSTEM NOTIFICATIONS ---
            if (lastMessageCount !== null && messages.length > lastMessageCount) {
                const latestMessage = messages[messages.length - 1];
                const isFromMe = parseInt(latestMessage.user_id) === parseInt(CURRENT_USER_ID);

                // Check if the incoming message belongs to another system member
                if (!isFromMe) {
                    // Play background sound alert chime
                    notificationSound.play().catch(e => console.log("Audio playback delayed until user interaction"));

                    // Fire browser desktop popup warning if user is focused on a different app window or browser tab
                    if ("Notification" in window && Notification.permission === "granted" && document.hidden) {
                        let previewText = latestMessage.message_text;
                        if (previewText.startsWith("[FILE:")) {
                            previewText = "Sent an attachment 📎";
                        }
                        
                        new Notification(`New message from ${latestMessage.first_name}`, {
                            body: previewText,
                            icon: 'assest/img/favicon.ico'
                        });
                    }
                }
            }
            
            // Keep the notification sync count locked to the current collection size
            lastMessageCount = messages.length;
            
            let htmlContent = "";
            messages.forEach(msg => {
                const isMe = parseInt(msg.user_id) === parseInt(CURRENT_USER_ID);
                const sideClass = isMe ? "outgoing" : "incoming";
                const senderName = isMe ? "You" : `${msg.first_name} ${msg.last_name} (${msg.role})`;
                
                // --- FILE ATTACHMENT RENDERING ENGINE ---
                let bubbleContent = "";
                if (msg.message_text.startsWith("[FILE:") && msg.message_text.endsWith("]")) {
                    const rawData = msg.message_text.substring(6, msg.message_text.length - 1);
                    const splitIndex = rawData.indexOf("|");
                    
                    if (splitIndex !== -1) {
                        const serverFile = rawData.substring(0, splitIndex);
                        const clientName = rawData.substring(splitIndex + 1);
                        const fileExt = clientName.split('.').pop().toLowerCase();
                        const images = ['jpg', 'jpeg', 'png', 'gif'];

                        if (images.includes(fileExt)) {
                            // Render inline image thumbnail preview block
                            bubbleContent = `
                                <div class="file-attachment-preview">
                                    <a href="uploads/${serverFile}" target="_blank">
                                        <img src="uploads/${serverFile}" class="img-fluid rounded-3 border mb-1" style="max-height: 180px; object-fit: cover;" alt="Chat attachment">
                                    </a>
                                    <div class="small opacity-75 text-truncate" style="max-width: 200px;"><i class="bi bi-image me-1"></i>${escapeHTML(clientName)}</div>
                                </div>`;
                        } else {
                            // Render file attachment card with download icon
                            bubbleContent = `
                                <a href="uploads/${serverFile}" target="_blank" class="d-flex align-items-center text-decoration-none p-2 bg-light rounded-3 border border-light-subtle text-dark" style="min-width: 210px;">
                                    <div class="bg-primary text-white rounded p-2 me-2 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; min-width: 38px;">
                                        <i class="bi bi-file-earmark-arrow-down fs-5"></i>
                                    </div>
                                    <div class="flex-grow-1 text-truncate" style="max-width: 160px;">
                                        <div class="small fw-semibold text-truncate mb-0 text-dark" style="font-size: 12px;">${escapeHTML(clientName)}</div>
                                        <span class="text-muted" style="font-size: 10px;">Click to open file</span>
                                    </div>
                                </a>`;
                        }
                    } else {
                        bubbleContent = escapeHTML(msg.message_text);
                    }
                } else {
                    bubbleContent = escapeHTML(msg.message_text);
                }
                
                htmlContent += `
                    <div class="msg-row ${sideClass}">
                        <div class="d-flex flex-column ${isMe ? 'align-items-end' : 'align-items-start'}" style="max-width: 75%;">
                            <span class="text-muted mb-1" style="font-size: 11px; font-weight: 500;">${senderName}</span>
                            <div class="msg-bubble rounded-4 shadow-sm">${bubbleContent}</div>
                            <span class="text-muted mt-1" style="font-size: 9px;">${formatTime(msg.sent_at)}</span>
                        </div>
                    </div>
                `;
            });
            
            chatWindow.innerHTML = htmlContent;
            chatWindow.scrollTop = chatWindow.scrollHeight;
        })
        .catch(err => console.error("Error synchronizing active stream:", err));
}

function submitUserMessage() {
    const inputField = document.getElementById("message-input");
    const sendButton = document.getElementById("btn-send");
    if (!inputField) return;

    const messageText = inputField.value.trim();
    if (!messageText || !currentChannelId) return;

    inputField.disabled = true;
    if (sendButton) sendButton.disabled = true;

    fetch("api/send_message.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
            channel_id: currentChannelId,
            message_text: messageText
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            inputField.value = "";
            loadMessages();
        } else {
            alert("Message delivery failure: " + (data.error || "Unknown Error"));
        }
    })
    .catch(err => console.error("Error transmission failure:", err))
    .finally(() => {
        inputField.disabled = false;
        if (sendButton) sendButton.disabled = false;
        inputField.focus();
    });
}

// Handles converting chosen file binary packages to async form data pipelines
function handleFileUpload(file) {
    if (!currentChannelId || !file) return;

    const tray = document.getElementById("upload-status-tray");
    const trayText = document.getElementById("upload-status-text");
    const fileInput = document.getElementById("file-input");

    if (tray && trayText) {
        trayText.textContent = `Uploading "${file.name}" (${(file.size / 1024 / 1024).toFixed(2)} MB)...`;
        tray.classList.remove("d-none");
    }

    const formData = new FormData();
    formData.append("chat_file", file);
    formData.append("channel_id", currentChannelId);

    fetch("api/upload_media.php", {
        method: "POST",
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            loadMessages();
        } else {
            alert("File upload failure: " + data.error);
        }
    })
    .catch(err => console.error("Media upload engine trace fail:", err))
    .finally(() => {
        if (tray) tray.classList.add("d-none");
        if (fileInput) fileInput.value = "";
    });
}

function escapeHTML(str) {
    if (!str) return '';
    return str.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");
}

function formatTime(dateString) {
    if (!dateString) return '';
    const date = new Date(dateString);
    return isNaN(date.getTime()) ? dateString : date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
}