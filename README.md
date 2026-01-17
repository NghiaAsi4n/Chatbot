# 🛍️ Chatbot Hỗ Trợ Khách Hàng – Hệ Thống Thương Mại Điện Tử

## 📖 Giới thiệu
Dự án xây dựng hệ thống website thương mại điện tử tích hợp chatbot hỗ trợ khách hàng bằng tiếng Việt.  
Chatbot có khả năng:
- Tìm kiếm và lọc sản phẩm (theo tên, thương hiệu, giá)
- So sánh sản phẩm
- Tra cứu đơn hàng qua email + mã đơn
- Giải đáp và hướng dẫn đặt hàng
- Xử lý fallback với AI Gemini

## 🧰 Công nghệ
- **Frontend:** HTML, CSS, JavaScript  
- **Backend:** PHP (MVC), MySQL  
- **NLP Engine:** Dialogflow (Google)  
- **AI Fallback:** Gemini API  
- **CRM Integration:** HubSpot CRM API  

## 🧱 Kiến trúc thư mục
WEBBANHANG/
├── app/
│ ├── controllers/
│ ├── models/
│ ├── views/
│ └── config/
├── public/
├── uploads/
├── index.php
└── .env.example