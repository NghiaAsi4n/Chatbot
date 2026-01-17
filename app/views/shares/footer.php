<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Chatbot Demo</title>

  <!-- Bootstrap 4.5 -->
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">

  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

  <!-- Dialogflow Messenger SDK -->
  <script src="https://www.gstatic.com/dialogflow-console/fast/messenger/bootstrap.js?v=1" defer></script>

  <style>
    body {
      font-family: 'Poppins', sans-serif;
      background: #f8f9fa; /* Nền xám nhạt */
    }

    /* Container chính */
    .chatbot-container {
      padding-top: 3rem;
      padding-bottom: 3rem;
      background: linear-gradient(to right, #ff6200, #fd9e40); /* Đổi nền thành gradient cam */
    }

    /* Tiêu đề */
    .chatbot-container h1 {
      color: white; /* Đổi màu chữ thành trắng để dễ đọc trên nền cam */
      background: linear-gradient(to right, #ff6200, #fd9e40); /* Nền tiêu đề cam */
      padding: 0.5rem 1rem;
      border-radius: 0.5rem;
      font-weight: 600;
      text-align: center;
      margin-bottom: 1.5rem;
    }

    /* Văn bản phụ */
    .chatbot-container p {
      color: white; /* Đổi màu chữ thành trắng để dễ đọc trên nền cam */
      text-align: center;
    }

    /* Màu sắc và kiểu dáng chatbot */
    df-messenger {
      --df-messenger-bot-message:rgb(245, 218, 168); /* Tin nhắn bot: xám nhạt */
      --df-messenger-user-message:rgb(245, 218, 168); /* Tin nhắn người dùng: cam */
      --df-messenger-button-titlebar: #ff6200; /* Thanh tiêu đề: cam */
      --df-messenger-send-icon: #ff6200; /* Icon gửi: cam */
      --df-messenger-font-color: #333; /* Màu chữ: xám đậm */
      --df-messenger-chip-color: #ff6200; /* Nút chip: cam */
      --df-messenger-chip-border-color: #e55a00; /* Viền chip: cam đậm */
    }

    df-messenger .df-messenger-wrapper {
      border-radius: 1rem !important; /* Bo góc như card */
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1); /* Shadow nhẹ */
    }

    df-messenger .df-messenger-chat {
      border-radius: 1rem !important; /* Bo góc khung chat */
    }

    /* Khung widget */
    #botwrap {
      position: fixed;
      right: 1.5rem;
      bottom: 6.5rem;
      width: 370px;
      max-height: 600px;
      display: none; /* Ẩn mặc định, sẽ mở tự động khi load */
      z-index: 999;
    }

    /* Nút tròn mở chatbot */
    #openbot {
      position: fixed;
      right: 1.5rem;
      bottom: 1.5rem;
      width: 64px;
      height: 64px;
      border-radius: 50%;
      background: #ff6200; /* Màu cam chính */
      border: none;
      outline: none;
      display: flex;
      align-items: center;
      justify-content: center;
      box-shadow: 0 4px 14px rgba(0, 0, 0, 0.25);
      transition: transform 0.25s ease, box-shadow 0.25s ease;
      cursor: pointer;
      z-index: 1000;
    }

    #openbot:hover {
      transform: scale(1.07);
      box-shadow: 0 6px 18px rgba(0, 0, 0, 0.35);
      background: #e55a00; /* Hover cam đậm */
    }

    /* Icon trong nút */
    #openbot i {
      color: white;
      font-size: 1.5rem;
      pointer-events: none;
    }

    /* Giữ icon không xoay khi nút xoay */
    #openbot.rotated i {
      transform: rotate(-45deg);
    }
  </style>
</head>
<body>
  <div class="container chatbot-container text-center">
    <h1 class="mb-4">Trò chuyện với trợ lý ảo</h1>
    <p>Nhấp vào nút ở góc phải dưới để bắt đầu trò chuyện 💬</p>
  </div>

  <!-- Nút mở -->
  <button id="openbot" aria-label="Mở chatbot">
    <i class="fas fa-comment-alt"></i>
  </button>

  <!-- Widget -->
  <div id="botwrap">
    <df-messenger id="dfchat"
      intent="WELCOME"
      chat-title="Chatbot hỗ trợ khách hàng (TMDT)"
      agent-id="0eaad1f9-edc4-481f-98d7-b8e23445e213"
      language-code="vi"
      chat-icon="">
    </df-messenger>
  </div>

  <!-- Libs -->
  <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.2/dist/umd/popper.min.js"></script>
  <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

  <script>
    /* Cấu hình nhanh */
    const btn = document.getElementById('openbot');
    const wrap = document.getElementById('botwrap');
    const df = document.getElementById('dfchat');

    let open = false;

    /* Hàm mở khung chat và giấu bong bóng gốc */
    function openDfChat() {
      const chatEl = df.shadowRoot?.querySelector('df-messenger-chat');
      if (!chatEl) return;

      /* Giấu bubble mặc định */
      const bubble = chatEl.shadowRoot?.querySelector('df-messenger-chat-bubble');
      if (bubble) bubble.style.display = 'none';

      /* Nếu chưa mở => click header để bung khung */
      const already = chatEl.hasAttribute('opened');
      if (!already) {
        const header = chatEl.shadowRoot?.querySelector('.header');
        header && header.click();
      }
    }

    /* Toggle */
    btn.addEventListener('click', () => {
      open = !open;
      wrap.style.display = open ? 'block' : 'none';
      btn.classList.toggle('rotated', open);
      btn.style.transform = open ? 'rotate(45deg)' : 'rotate(0deg)';

      if (open) {
        setTimeout(openDfChat, 300);
      }
    });

    /* Tự động mở khung chat khi trang load */
    document.addEventListener('DOMContentLoaded', () => {
      open = true;
      wrap.style.display = 'block';
      btn.classList.add('rotated');
      btn.style.transform = 'rotate(45deg)';
      setTimeout(openDfChat, 500); /* Đợi SDK render rồi mở khung */
    });
  </script>
</body>
</html>