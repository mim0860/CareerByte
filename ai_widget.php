<!-- CareerByte AI Mentor Widget (Direct Browser-to-AI, Zero Server Block) -->
<style>
  #cb-ai-toggle {
    position: fixed;
    bottom: 24px;
    right: 24px;
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    color: #fff;
    border: none;
    box-shadow: 0 10px 25px rgba(99, 102, 241, 0.4);
    cursor: pointer;
    z-index: 9999;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 26px;
    transition: transform 0.25s ease, box-shadow 0.25s ease;
  }
  #cb-ai-toggle:hover {
    transform: translateY(-3px) scale(1.05);
    box-shadow: 0 14px 30px rgba(99, 102, 241, 0.5);
  }

  #cb-ai-box {
    position: fixed;
    bottom: 96px;
    right: 24px;
    width: 370px;
    max-width: calc(100vw - 32px);
    height: 500px;
    max-height: calc(100vh - 120px);
    background: #ffffff;
    border-radius: 18px;
    box-shadow: 0 18px 45px rgba(15, 23, 42, 0.18);
    border: 1px solid #e2e8f0;
    display: none;
    flex-direction: column;
    overflow: hidden;
    z-index: 9999;
    font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
  }
  #cb-ai-box.open {
    display: flex;
    animation: cbSlideUp 0.25s ease-out;
  }
  @keyframes cbSlideUp {
    from { opacity: 0; transform: translateY(14px); }
    to { opacity: 1; transform: translateY(0); }
  }

  .cb-ai-header {
    background: linear-gradient(135deg, #4f46e5, #7c3aed);
    color: #fff;
    padding: 14px 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
  }
  .cb-ai-header-info {
    display: flex;
    align-items: center;
    gap: 10px;
  }
  .cb-ai-avatar {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.2);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
  }
  .cb-ai-title {
    font-size: 15px;
    font-weight: 600;
    margin: 0;
  }
  .cb-ai-status {
    font-size: 11px;
    color: #c7d2fe;
    display: flex;
    align-items: center;
    gap: 5px;
  }
  .cb-ai-dot {
    width: 7px;
    height: 7px;
    background: #4ade80;
    border-radius: 50%;
  }
  .cb-ai-close {
    background: transparent;
    border: none;
    color: #e0e7ff;
    font-size: 20px;
    cursor: pointer;
    padding: 4px;
    line-height: 1;
  }
  .cb-ai-close:hover { color: #fff; }

  .cb-ai-messages {
    flex: 1;
    padding: 14px;
    overflow-y: auto;
    background: #f8fafc;
    display: flex;
    flex-direction: column;
    gap: 10px;
  }
  .cb-msg {
    max-width: 84%;
    padding: 10px 14px;
    border-radius: 14px;
    font-size: 13.5px;
    line-height: 1.5;
    word-wrap: break-word;
    white-space: pre-wrap;
  }
  .cb-msg.bot {
    align-self: flex-start;
    background: #ede9fe;
    color: #1e1b4b;
    border-bottom-left-radius: 4px;
  }
  .cb-msg.user {
    align-self: flex-end;
    background: linear-gradient(135deg, #6366f1, #7c3aed);
    color: #ffffff;
    border-bottom-right-radius: 4px;
  }

  .cb-ai-chips {
    display: flex;
    gap: 6px;
    padding: 8px 12px;
    background: #f8fafc;
    border-top: 1px solid #f1f5f9;
    overflow-x: auto;
  }
  .cb-chip {
    background: #eef2ff;
    color: #4f46e5;
    border: 1px solid #c7d2fe;
    border-radius: 999px;
    padding: 4px 10px;
    font-size: 11.5px;
    white-space: nowrap;
    cursor: pointer;
    transition: background 0.2s;
  }
  .cb-chip:hover { background: #e0e7ff; }

  .cb-ai-input-area {
    display: flex;
    padding: 10px 12px;
    background: #ffffff;
    border-top: 1px solid #e2e8f0;
    gap: 8px;
  }
  #cb-ai-input {
    flex: 1;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    padding: 9px 12px;
    font-size: 13.5px;
    outline: none;
    transition: border-color 0.2s;
  }
  #cb-ai-input:focus { border-color: #6366f1; }
  #cb-ai-send {
    background: #6366f1;
    color: #fff;
    border: none;
    border-radius: 10px;
    padding: 0 15px;
    font-size: 13.5px;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.2s;
  }
  #cb-ai-send:hover { background: #4f46e5; }
  #cb-ai-send:disabled { background: #94a3b8; cursor: not-allowed; }
</style>

<button id="cb-ai-toggle" title="CareerByte AI Mentor">🤖</button>

<div id="cb-ai-box">
  <div class="cb-ai-header">
    <div class="cb-ai-header-info">
      <div class="cb-ai-avatar">🤖</div>
      <div>
        <h4 class="cb-ai-title">CareerByte AI Mentor</h4>
        <div class="cb-ai-status"><span class="cb-ai-dot"></span> Online • Ready to help</div>
      </div>
    </div>
    <button class="cb-ai-close" id="cb-ai-close">&times;</button>
  </div>

  <div class="cb-ai-messages" id="cb-ai-messages">
    <div class="cb-msg bot">Hi! I'm your CareerByte AI Mentor. Ask me anything—coding help, C++/Java tips, project ideas, or career advice!</div>
  </div>

  <div class="cb-ai-chips">
    <button class="cb-chip" onclick="cbQuickAsk('Give me a C++ learning roadmap')">C++ Roadmap</button>
    <button class="cb-chip" onclick="cbQuickAsk('Suggest final year CSE project ideas')">Project Ideas</button>
    <button class="cb-chip" onclick="cbQuickAsk('Tips for software engineering interview')">Interview Tips</button>
  </div>

  <div class="cb-ai-input-area">
    <input type="text" id="cb-ai-input" placeholder="Ask CareerByte AI..." autocomplete="off" />
    <button id="cb-ai-send">Send</button>
  </div>
</div>

<script>
  (function () {
    const toggleBtn = document.getElementById('cb-ai-toggle');
    const closeBtn = document.getElementById('cb-ai-close');
    const chatBox = document.getElementById('cb-ai-box');
    const msgContainer = document.getElementById('cb-ai-messages');
    const inputField = document.getElementById('cb-ai-input');
    const sendBtn = document.getElementById('cb-ai-send');

    const chatHistory = [
      {
        role: 'system',
        content: 'You are CareerByte AI Mentor, a helpful, encouraging programming and career mentor for CSE students. Give clear, concise, and practical answers.'
      }
    ];

    toggleBtn.addEventListener('click', () => {
      chatBox.classList.toggle('open');
      if (chatBox.classList.contains('open')) inputField.focus();
    });

    closeBtn.addEventListener('click', () => {
      chatBox.classList.remove('open');
    });

    function appendMessage(text, sender) {
      const div = document.createElement('div');
      div.className = 'cb-msg ' + sender;
      div.textContent = text;
      msgContainer.appendChild(div);
      msgContainer.scrollTop = msgContainer.scrollHeight;
      return div;
    }

    async function sendMessage(customText) {
      const text = (customText || inputField.value).trim();
      if (!text) return;

      appendMessage(text, 'user');
      if (!customText) inputField.value = '';
      inputField.disabled = true;
      sendBtn.disabled = true;

      chatHistory.push({ role: 'user', content: text });
      const typingDiv = appendMessage('Thinking...', 'bot');

      try {
        const response = await fetch('https://text.pollinations.ai/', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            messages: chatHistory,
            model: 'openai',
            private: true
          })
        });

        if (!response.ok) throw new Error('API Error: ' + response.status);

        const reply = await response.text();
        typingDiv.textContent = reply.trim() || 'Sorry, I could not generate a response.';
        chatHistory.push({ role: 'assistant', content: typingDiv.textContent });
      } catch (err) {
        typingDiv.textContent = 'Connection issue—please try sending your question again.';
      } finally {
        inputField.disabled = false;
        sendBtn.disabled = false;
        inputField.focus();
        msgContainer.scrollTop = msgContainer.scrollHeight;
      }
    }

    window.cbQuickAsk = function (promptText) {
      sendMessage(promptText);
    };

    sendBtn.addEventListener('click', () => sendMessage());
    inputField.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') sendMessage();
    });
  })();
</script>