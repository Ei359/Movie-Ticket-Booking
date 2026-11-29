# CineBook – Online Movie Ticket Booking & Management System

## Live Demo

### Customer / User Interface

[View CineBook Customer Website](https://cinebook-demo.rf.gd)

The customer interface allows users to browse movies, check showtimes, select seats, complete simulated payments, and manage their bookings.

### Administrator Interface

[View CineBook Admin Login](https://cinebook-demo.rf.gd/admin/login.php)

The administrator dashboard provides movie, showtime, seat, booking, review, customer support, and revenue report management.

**Note:** CineBook is an educational project. All payments are simulated, and no real transactions are processed.

Visitors can browse movies, register, log in, select seats, and make simulated bookings.

CineBook is a web-based movie ticket booking and management system developed using PHP, MySQL, HTML5, CSS3, Bootstrap 5, and JavaScript.

The system allows customers to browse movies, explore showtimes, select seats, complete a simulated payment, and manage their bookings online.

It also includes a separate administrator dashboard where administrators can manage movies, showtimes, seating arrangements, bookings, customer reviews, support messages, and booking reports.

The project was developed to demonstrate practical frontend development, backend programming, database management, authentication, and administrative system functionality.

---

## Project Preview

CineBook provides separate interfaces for customers and administrators. The following screenshots demonstrate the main features and workflows of both sides of the application.

### Customer Interface

The customer interface allows users to browse movies, check showtimes, select seats, simulate ticket payments, and manage their bookings.

**1. Homepage**

The homepage introduces CineBook and provides navigation to movies, showtimes, information, and contact pages. Customers can log in or register to access booking features.

![CineBook Homepage](screenshots/user/01-homepage.png)

**2. Movie Catalogue**

Displays the available movie collection with movie posters, genres, release status, duration, and language. Customers can browse movies and identify which films are currently showing or coming soon.

![Movie Catalogue](screenshots/user/02-movie-catalogue.png)

**3. Movie Details and Showtimes**

Shows detailed information about a selected movie, including its poster, description, genre, duration, language, release date, and trailer preview. Customers can continue to select an available showtime.

![Movie Details](screenshots/user/03-movie-details.png)

**4. Seat Selection**

Displays the cinema seating layout for a selected showtime. Customers can select available seats, review seat availability, and see the ticket price and booking total before proceeding.

![Seat Selection](screenshots/user/04-seat-selection.png)

**5. Payment and Booking**

Provides payment method selection and a simulated payment confirmation process. Customers can review their booking information and total amount before submitting a booking.

Note: Payments are simulated for demonstration purposes. No real financial transactions are processed.

![Payment Interface](screenshots/user/05-payment.png)

**6. My Bookings**

Allows customers to review their booking history, including booking references, selected movies, showtimes, seats, ticket amounts, and booking statuses. Customers can track whether their bookings are pending or confirmed.

![Booking History](screenshots/user/06-my-bookings.png)

### Administrator Interface

The administrator panel provides tools to manage cinema operations, including movies, showtimes, bookings, seats, customer feedback, messages, and reports.

**1. Admin Dashboard**

Provides an overview of cinema operations, displaying movie records, upcoming showtimes, daily bookings, confirmed revenue, and reviews awaiting responses. It also includes recent booking activity and quick access to common administrative tasks.

![Admin Dashboard](screenshots/admin/01-dashboard.png)

**2. Movie Management**

Allows administrators to add new movies, search and filter existing records, update movie information, and manage movie availability. Movies with booking history are protected from deletion.

![Movie Management](screenshots/admin/02-manage-movies.png)

**3. Showtime Management**

Allows administrators to schedule movie screenings by selecting a movie, date, time, cinema hall, and seat layout template. Existing showtimes can also be searched and filtered.

![Showtime Management](screenshots/admin/03-manage-showtimes.png)

**4. Booking Management**

Displays customer booking records with booking IDs, customer details, movie information, selected seats, payment amounts, and booking statuses. Administrators can review bookings and confirm or cancel pending reservations.

![Booking Management](screenshots/admin/04-manage-bookings.png)

**5. Seat Management**

Allows administrators to select a showtime and manage its seat inventory. This section supports seat availability, pricing, and booked-seat status management.

![Seat Management](screenshots/admin/05-manage-seats.png)

**6. Customer Reviews and Support**

Allows administrators to review customer feedback, search and filter reviews, hide or remove inappropriate reviews, and publish official responses to customer comments.

![Reviews and Support](screenshots/admin/06-reviews-support.png)

**7. Customer Message Management**

Provides a customer support interface for viewing submitted messages, checking message statuses, searching customer enquiries, and creating or updating administrative replies.

![message management](screenshots/admin/07-manage-messages.png)

**8. Booking and Revenue Reports**

Allows administrators to generate reports for selected date ranges. The reporting section summarizes total bookings, confirmed, pending and cancelled reservations, confirmed revenue, daily performance, and booking performance by cinema hall.

![Admin Reports](screenshots/admin/08-reports.png)

---

## Main Features

CineBook has two main sections:

- Customer/User Section
- Administrator Section

## 1. Customer / User Section

The customer interface allows users to explore movies and complete the ticket booking process.

### 1.1 Customer Registration and Login

- Create a new customer account.
- Register using personal information and login credentials.
- Validate registration information.
- Securely store passwords using password hashing.
- Login using registered email and password.
- Protect customer accounts with login-attempt restrictions.

### 1.2 Browse Movies

- View available movies in the movie catalogue.
- Search for movies by title.
- Filter movies by genre and availability status.
- Sort movie listings.
- View movie posters and information.

### 1.3 Movie Details

Customers can view detailed information about selected movies, including:

- Movie title and poster.
- Genre and description.
- Duration and language.
- Release date.
- Movie trailer.

### 1.4 Showtime Selection

- Select a movie.
- Browse available showtimes.
- Choose a preferred screening date.
- Select an available time.
- View the cinema hall associated with the selected showtime.

### 1.5 Interactive Seat Selection

- View the seating layout for a selected showtime.
- Identify available and occupied seats.
- Select multiple seats.
- View selected seat numbers.
- Calculate the booking total based on selected seat prices.
- Prevent customers from selecting unavailable seats.

### 1.6 Payment and Booking

- Review selected movie and showtime information.
- Check selected seats and booking costs.
- Choose a payment option.
- Complete a simulated payment process.
- Generate a booking record after successful payment simulation.

New bookings are initially assigned **Pending** status until an administrator reviews and confirms them.

### 1.7 My Bookings

Customers can access their booking history and view:

- Booking ID.
- Movie information.
- Cinema hall.
- Screening date and time.
- Selected seats.
- Booking status.
- Total booking amount.

Additional functions:

- View pending and confirmed bookings.
- Access confirmed ticket details.
- Download confirmed tickets.
- Cancel eligible bookings.
- Release cancelled seats for future bookings.

### 1.8 Notifications

- Receive in-application booking notifications.
- View booking confirmation updates.
- Check notification history.
- Manage notification preferences.

### 1.9 Customer Reviews

- Submit a movie-related customer review.
- Provide a rating.
- View published customer feedback.
- Read official administrator responses.

### 1.10 Customer Support

- Submit support enquiries.
- Select a support category.
- Describe booking, payment, seat selection, or technical problems.
- View administrator replies through the customer message area.

### 1.11 Profile and Account Settings

- Update customer name and email.
- Upload or change profile photos.
- Change account password.
- Customize interface theme.
- Manage notification preferences.
- Manage account settings and account deletion.

---

## 2. Administrator Section

The administrator section provides a separate authenticated dashboard for managing the movie booking system.

### 2.1 Administrator Authentication

- Separate administrator login interface.
- Authenticate administrator credentials.
- Restrict administrative pages to authorized administrators.
- Manage administrator sessions.
- Provide administrator logout functionality.

### 2.2 Administrator Dashboard

The dashboard provides an overview of the system's activities.

**Dashboard information includes:**

- Total movies.
- Upcoming showtimes.
- Today's bookings.
- Today's confirmed revenue.
- Customer reviews waiting for a reply.
- Recent booking activities.
- Recent customer reviews.

It also provides quick access to the main management sections.

### 2.3 Movie Management

Administrators can manage movie information throughout the system.

**Available operations:**

- Add new movies.
- Edit existing movie information.
- Update movie titles and descriptions.
- Manage movie genres.
- Update duration and language.
- Set release dates.
- Add or replace movie posters.
- Add movie trailer URLs.
- Update movie availability status.
- Search and filter movie records.
- Delete eligible movie records.

The system protects movies that have existing booking history from deletion.

### 2.4 Showtime Management

Administrators can organize movie screening schedules.

**Available operations:**

- Create new showtimes.
- Select the associated movie.
- Set screening dates.
- Set screening times.
- Assign cinema halls.
- Select a seating layout template.
- Edit existing showtime information.
- View associated bookings and seats.
- Delete eligible showtimes.

### 2.5 Seat Management

Administrators can manage seating inventory for individual showtimes.

**Available operations:**

- Select a showtime to manage its seats.
- Add new seats.
- Edit seat information.
- Set seat numbers.
- Define seat types.
- Configure seat capacity.
- Set ticket prices in MMK.
- View available and booked seats.
- Delete eligible seat records.
- Release orphaned booked-seat states when no active booking remains.

### 2.6 Booking Management

Administrators can review and manage customer bookings.

**Available operations:**

- View customer booking records.
- Search and filter bookings.
- View booking IDs and customer information.
- Review selected movies and showtimes.
- Check selected seats and booking amounts.
- Identify Pending, Confirmed, and Cancelled bookings.
- Confirm eligible pending bookings.
- Cancel bookings when required.
- Track booking status changes.

**Booking status workflow:**

- Pending – Payment simulation has been completed and the booking awaits administrator confirmation.
- Confirmed – Administrator has reviewed and confirmed the booking.
- Cancelled – The booking has been cancelled and associated seats are released.

Once a booking is confirmed, the customer can access the confirmed ticket details.

### 2.7 Customer Review Management

Administrators can moderate and respond to customer feedback.

**Available operations:**

- View customer reviews.
- Search reviews by customer or review content.
- Filter reviews by reply and publication status.
- Read customer ratings.
- Write official administrator responses.
- Update existing replies.
- Publish or hide reviews.
- Delete inappropriate reviews.

### 2.8 Customer Support Management

Administrators can manage customer support enquiries.

**Available operations:**

- View submitted customer messages.
- Search and filter support enquiries.
- Read customer questions and problems.
- Send administrator replies.
- Update message statuses.
- Mark messages as Read.
- Track Replied messages.
- Close resolved enquiries.
- Reopen previously closed messages.

### 2.9 Booking and Revenue Reports

Administrators can review booking performance within a selected date range.

**Reports include:**

- Total booking activity.
- Confirmed bookings.
- Pending bookings.
- Cancelled bookings.
- Confirmed ticket revenue.
- Daily booking performance.
- Performance by cinema hall.
- Top-performing movies.

Revenue calculations use saved ticket prices from confirmed bookings. Pending and cancelled bookings are excluded.

---

## Booking Workflow

The main customer booking process follows this sequence:

1. Customer registers or logs in.
2. Customer browses available movies.
3. Customer selects a movie.
4. Customer chooses a showtime.
5. Customer selects available seats.
6. Customer reviews the booking summary.
7. Customer completes the simulated payment.
8. The booking is created with Pending status.
9. Administrator reviews and confirms the booking.
10. Customer can view and download the confirmed ticket.

If a booking is cancelled, the associated seats become available again.

---

## Technologies Used

| Technology | Purpose |
|---|---|
| HTML5 | Webpage structure |
| CSS3 | Styling and layout |
| Bootstrap 5 | Responsive interface and UI components |
| JavaScript | Interactive functionality and seat selection |
| PHP | Backend processing and application logic |
| MySQL | Database management |
| phpMyAdmin | Database administration |
| Git | Version control |
| GitHub | Source code hosting |

---

## System Architecture

CineBook follows a three-tier architecture.

**1. Presentation Layer**
- HTML5
- CSS3
- Bootstrap 5
- JavaScript

Responsible for the customer interface, administrator dashboard, navigation, forms, and interactive features.

**2. Application Layer**
- PHP

Responsible for authentication, booking operations, seat management, simulated payments, customer functions, and administrator operations.

**3. Data Layer**
- MySQL
- phpMyAdmin

Stores and manages customer information, movies, showtimes, seats, bookings, payments, reviews, messages, and notifications.

---

## Project Structure

```text
Movie-Ticket-Booking/
│
├── admin/
│   ├── includes/
│   ├── js/
│   ├── dashboard.php
│   ├── login.php
│   ├── manage_movies.php
│   ├── manage_showtimes.php
│   ├── manage_seats.php
│   ├── manage_bookings.php
│   ├── reviews.php
│   ├── manage_messages.php
│   └── reports.php
│
├── css/
│   ├── bootstrap.css
│   └── bootstrap.min.css
│
├── includes/
│   ├── db.php
│   ├── header.php
│   ├── navbar.php
│   ├── footer.php
│   └── notification_helper.php
│
├── js/
│   ├── booking.js
│   ├── payment.js
│   ├── register.js
│   ├── login.js
│   └── other scripts
│
├── screenshots/
│   ├── admin/
│   │   ├── 01-dashboard.png
│   │   ├── 02-manage-movies.png
│   │   ├── 03-manage-showtimes.png
│   │   ├── 04-manage-bookings.png
│   │   ├── 05-manage-seats.png
│   │   ├── 06-reviews-support.png
│   │   ├── 07-manage-messages.png
│   │   └── 08-reports.png
│   │
│   └── user/
│       ├── 01-homepage.png
│       ├── 02-movie-catalogue.png
│       ├── 03-movie-details.png
│       ├── 04-seat-selection.png
│       ├── 05-payment.png
│       └── 06-my-bookings.png
│
├── uploads/
│   ├── images/
│   ├── posters/
│   └── profiles/
│
├── about.php
├── booking.php
├── coming_soon.php
├── contact.php
├── index.php
├── login.php
├── logout.php
├── messages.php
├── movie_details.php
├── movies.php
├── my_bookings.php
├── notifications.php
├── payment.php
├── privacy.php
├── profile.php
├── register.php
├── save_cookie_consent.php
├── settings.php
├── showtimes.php
└── terms.php
```

---

## Getting Started

### Requirements

- PHP 8.0 or later
- MySQL
- MAMP or XAMPP
- phpMyAdmin
- Web browser
- Visual Studio Code (recommended)

### Installation

**1. Clone the repository**

```bash
git clone https://github.com/Ei359/Movie-Ticket-Booking.git
```

**2. Move the project into your local server directory**

For MAMP:

```text
MAMP/htdocs/Movie-Ticket-Booking
```

**3. Create the database**

Open phpMyAdmin and create a database named:

```text
movie_booking_etk
```

Import the project database SQL export into this database.

**4. Configure the database connection**

Open:

```text
includes/db.php
```

Update the database host, database name, username, password, and MySQL port according to your local MAMP or XAMPP configuration.

**5. Start the local server**

Start Apache and MySQL using MAMP or XAMPP.

**6. Open CineBook**

For a MAMP installation using Apache port 8888:

```text
http://localhost:8888/Movie-Ticket-Booking/
```

Adjust the URL if your local server uses a different port or folder name.

---

## Important Notes and Limitations

- The payment module uses simulated transactions. No real payment gateway is connected.
- Notifications are handled within the application; external SMS and email delivery are not implemented.
- A native mobile application is not included.
- The application requires a PHP and MySQL environment to run.
- The current project archive does not include a database SQL export. A sanitized database export must be added separately for other developers to reproduce the complete database locally.
- Do not publish real customer records, private profile photos, or production credentials in the public repository.

---

## Future Improvements

Possible future enhancements include:

- Integration with real payment gateways.
- Email and SMS notification services.
- Advanced booking and revenue analytics.
- Mobile application development.
- Improved deployment and cloud database integration.

---

## What I Learned

Through this project, I gained practical experience in:

- Developing a full-stack web application using PHP and MySQL.
- Designing and managing relational databases.
- Implementing customer registration and authentication.
- Building separate customer and administrator interfaces.
- Developing CRUD operations for movies, showtimes, and seats.
- Implementing booking workflows and seat availability management.
- Handling form validation and server-side processing.
- Managing user sessions and access permissions.
- Testing application functionality and handling errors.
- Organizing a software project using a structured development approach.

---

## Author

**Ei Thazin Khine**

Computing Student | Frontend & Web Developer

- Portfolio: https://ei-thazin-khine-portfolio.vercel.app
- GitHub: https://github.com/Ei359

---

**Project:** CineBook – Online Movie Ticket Booking and Management System

**Development:** Academic Computing Project

**Purpose:** Educational and portfolio demonstration.
