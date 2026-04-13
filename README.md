# CampusBuy | College E-Commerce Marketplace

CampusBuy is a dynamic e-commerce platform designed specifically for college students to buy and sell items within their campus community.

## 🚀 Live Demo
You can view a static preview of the frontend here: **[Link to GitHub Pages]** (once enabled)

## ✨ Features
- **Student-to-Student Marketplace**: Easy way to list and find items.
- **Product Search**: Integrated search bar for finding books, electronics, and more.
- **Seller Dashboard**: Manage your listings and track sales.
- **Real-time Messaging**: Communicate directly with buyers/sellers.
- **Secure Transaction Flow**: Cash-on-delivery or meetup-based confirmations.

## 🛠️ Technology Stack
- **Frontend**: HTML5, CSS3 (Modern UI with Glassmorphism)
- **Backend**: PHP 8.x
- **Database**: MySQL
- **Tooling**: XAMPP / Apache

## 📦 Installation & Setup

To run this project locally, follow these steps:

1. **Clone the repository**:
   ```bash
   git clone https://github.com/your-username/E_commer.git
   ```

2. **Move to XAMPP htdocs**:
   Copy the project folder to `C:\xampp\htdocs\E_commer`.

3. **Setup Database**:
   - Open **phpMyAdmin** (`http://localhost/phpmyadmin`).
   - Create a new database named `e_commer`.
   - Import the `schema.sql` file provided in the project root.

4. **Configure Database Connection**:
   Update `includes/config.php` with your database credentials if necessary.

5. **Run the App**:
   Start Apache and MySQL in XAMPP, then visit `http://localhost/E_commer` in your browser.

## 📁 Project Structure
- `index.php`: Main landing page (Dynamic)
- `index.html`: Static frontend demo for GitHub Pages
- `admin.php`: Administrative control panel
- `dashboard.php`: User/Seller dashboard
- `css/`: Custom styling
- `uploads/`: Product images

## 📄 License
This project is open-source and available for educational purposes.
