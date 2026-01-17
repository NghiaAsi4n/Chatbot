<?php include 'app/views/shares/header.php'; ?>

<style>
  body {
    font-family: 'Poppins', sans-serif;
    background: #f8f9fa; /* Nền xám nhạt */
  }

  /* Container chính */
  .chat-history-container {
    padding-top: 3rem;
    padding-bottom: 3rem;
  }

  /* Tiêu đề */
  h2 {
    color: #ff6200; /* Màu cam chính */
    font-weight: 600;
    text-align: center;
    margin-bottom: 2rem;
    position: relative;
  }

  h2::after {
    content: '';
    position: absolute;
    bottom: -0.5rem;
    left: 50%;
    transform: translateX(-50%);
    width: 50px;
    height: 4px;
    background: #ff6200; /* Đường gạch dưới cam */
    border-radius: 2px;
  }

  /* Card bao quanh bảng */
  .chat-history-card {
    background: white;
    border-radius: 1rem; /* Bo góc như card sản phẩm */
    padding: 1.5rem;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1); /* Shadow nhẹ */
    border: none;
    transition: transform 0.3s, box-shadow 0.3s;
  }

  .chat-history-card:hover {
    transform: translateY(-5px); /* Hiệu ứng hover */
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.15);
  }

  /* Bảng */
  .table {
    border-radius: 0.5rem;
    overflow: hidden;
  }

  .table thead {
    background: #ff6200; /* Header màu cam */
    color: white; /* Chữ trắng trên header */
  }

  .table thead th {
    border: none;
    font-weight: 600;
    text-align: center;
  }

  .table tbody tr {
    transition: background 0.2s;
  }

  .table tbody tr:hover {
    background: #f8f9fa; /* Nền xám nhạt khi hover */
  }

  .table td {
    vertical-align: middle;
    text-align: center;
    color: #333; /* Màu chữ đậm */
  }

  .table td:nth-child(2), /* Người dùng */
  .table td:nth-child(3), /* Tin nhắn */
  .table td:nth-child(4), /* Intent */
  .table td:nth-child(5) { /* Chatbot trả lời */
    text-align: left;
  }

  /* Điều chỉnh độ rộng các cột */
  .table th:nth-child(1), /* ID */
  .table td:nth-child(1) {
    width: 5%; /* Cột ID nhỏ nhất */
  }

  .table th:nth-child(2), /* Người dùng */
  .table td:nth-child(2) {
    width: 10%;
  }

  .table th:nth-child(3), /* Tin nhắn */
  .table td:nth-child(3) {
    width: 20%;
  }

  .table th:nth-child(4), /* Intent */
  .table td:nth-child(4) {
    width: 15%;
  }

  .table th:nth-child(5), /* Chatbot trả lời */
  .table td:nth-child(5) {
    width: 40%; /* Cột Chatbot trả lời rộng nhất */
    min-width: 300px; /* Đảm bảo không bị co quá nhỏ */
  }

  .table th:nth-child(6), /* Thời gian */
  .table td:nth-child(6) {
    width: 10%;
  }

  /* Văn bản đặc biệt */
  .table td:where(:nth-child(3), :nth-child(4), :nth-child(5)) {
    word-wrap: break-word;
    max-width: 0;
  }

  .table td:where(:nth-child(3), :nth-child(4), :nth-child(5)) p {
    margin: 0;
    white-space: pre-wrap;
  }
</style>

<div class="container chat-history-container">
  <h2>Lịch sử trò chuyện người dùng 🧾</h2>

  <div class="chat-history-card">
    <table class="table table-bordered table-hover">
      <thead class="thead-dark">
        <tr>
          <th>ID</th>
          <th>Người dùng</th>
          <th>Tin nhắn</th>
          <th>Intent</th>
          <th>Chatbot trả lời</th>
          <th>Thời gian</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($logs as $log): ?>
          <tr>
            <td><?= $log['id'] ?></td>
            <td><?= htmlspecialchars($log['user_id'] ?? 'Ẩn danh') ?></td>
            <td><?= htmlspecialchars($log['message']) ?></td>
            <td><?= $log['intent_detected'] ?? '-' ?></td>
            <td><?= nl2br(htmlspecialchars($log['response'] ?? '[Không có phản hồi]')) ?></td>
            <td><?= $log['created_at'] ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include 'app/views/shares/footer.php'; ?>