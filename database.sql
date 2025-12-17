-- =====================================================
-- PHP Dynamic Form Builder - Database Schema
-- =====================================================
-- No hardcoded forms - Everything is dynamic
-- =====================================================

-- Drop existing tables (if any)
DROP TABLE IF EXISTS form_response_values;
DROP TABLE IF EXISTS form_responses;
DROP TABLE IF EXISTS field_options;
DROP TABLE IF EXISTS form_fields;
DROP TABLE IF EXISTS forms;
DROP TABLE IF EXISTS users;

-- =====================================================
-- Table 1: users (Simple user table)
-- =====================================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert sample users
INSERT INTO users (username, email) VALUES 
('John Doe', 'john@example.com'),
('Jane Smith', 'jane@example.com'),
('Admin User', 'admin@example.com');

-- =====================================================
-- Table 2: forms (Store all forms created by admin)
-- =====================================================
CREATE TABLE forms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    form_name VARCHAR(255) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Table 3: form_fields (Store all fields for each form)
-- =====================================================
CREATE TABLE form_fields (
    id INT AUTO_INCREMENT PRIMARY KEY,
    form_id INT NOT NULL,
    label VARCHAR(255) NOT NULL,
    type ENUM('text', 'textarea', 'number', 'email', 'date', 'dropdown', 'checkbox', 'radio') NOT NULL,
    required TINYINT(1) DEFAULT 0,
    placeholder VARCHAR(255),
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (form_id) REFERENCES forms(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Table 4: field_options (Store options for dropdown/radio/checkbox)
-- =====================================================
CREATE TABLE field_options (
    id INT AUTO_INCREMENT PRIMARY KEY,
    field_id INT NOT NULL,
    option_text VARCHAR(255) NOT NULL,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (field_id) REFERENCES form_fields(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Table 5: form_responses (Store each form submission)
-- =====================================================
CREATE TABLE form_responses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    form_id INT NOT NULL,
    user_id INT,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (form_id) REFERENCES forms(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Table 6: form_response_values (Store actual field values)
-- =====================================================
CREATE TABLE form_response_values (
    id INT AUTO_INCREMENT PRIMARY KEY,
    response_id INT NOT NULL,
    field_id INT NOT NULL,
    value TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (response_id) REFERENCES form_responses(id) ON DELETE CASCADE,
    FOREIGN KEY (field_id) REFERENCES form_fields(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Sample Data for Testing
-- =====================================================

-- Sample Form 1: Job Application Form
INSERT INTO forms (form_name, description) VALUES 
('Job Application Form', 'Apply for positions at our company');

SET @form1_id = LAST_INSERT_ID();

INSERT INTO form_fields (form_id, label, type, required, placeholder, sort_order) VALUES
(@form1_id, 'Full Name', 'text', 1, 'Enter your full name', 1),
(@form1_id, 'Email Address', 'email', 1, 'your.email@example.com', 2),
(@form1_id, 'Phone Number', 'text', 1, '+1 234 567 8900', 3),
(@form1_id, 'Position Applied For', 'dropdown', 1, '', 4),
(@form1_id, 'Years of Experience', 'number', 1, '0', 5),
(@form1_id, 'Gender', 'radio', 0, '', 6),
(@form1_id, 'Cover Letter', 'textarea', 0, 'Tell us about yourself...', 7),
(@form1_id, 'Available Days', 'checkbox', 0, '', 8);

-- Get field IDs for options
SET @field_position = (SELECT id FROM form_fields WHERE form_id = @form1_id AND label = 'Position Applied For');
SET @field_gender = (SELECT id FROM form_fields WHERE form_id = @form1_id AND label = 'Gender');
SET @field_days = (SELECT id FROM form_fields WHERE form_id = @form1_id AND label = 'Available Days');

-- Options for Position dropdown
INSERT INTO field_options (field_id, option_text, sort_order) VALUES
(@field_position, 'Software Developer', 1),
(@field_position, 'UI/UX Designer', 2),
(@field_position, 'Project Manager', 3),
(@field_position, 'Data Analyst', 4);

-- Options for Gender radio
INSERT INTO field_options (field_id, option_text, sort_order) VALUES
(@field_gender, 'Male', 1),
(@field_gender, 'Female', 2),
(@field_gender, 'Other', 3);

-- Options for Available Days checkbox
INSERT INTO field_options (field_id, option_text, sort_order) VALUES
(@field_days, 'Monday', 1),
(@field_days, 'Tuesday', 2),
(@field_days, 'Wednesday', 3),
(@field_days, 'Thursday', 4),
(@field_days, 'Friday', 5);

-- Sample Form 2: Feedback Form
INSERT INTO forms (form_name, description) VALUES 
('Customer Feedback Form', 'We value your feedback');

SET @form2_id = LAST_INSERT_ID();

INSERT INTO form_fields (form_id, label, type, required, placeholder, sort_order) VALUES
(@form2_id, 'Your Name', 'text', 1, 'Enter your name', 1),
(@form2_id, 'Email', 'email', 1, 'your.email@example.com', 2),
(@form2_id, 'Overall Rating', 'dropdown', 1, '', 3),
(@form2_id, 'What did you like?', 'checkbox', 0, '', 4),
(@form2_id, 'Comments', 'textarea', 0, 'Share your thoughts...', 5),
(@form2_id, 'Would you recommend us?', 'radio', 1, '', 6);

-- Options for Rating dropdown
SET @field_rating = (SELECT id FROM form_fields WHERE form_id = @form2_id AND label = 'Overall Rating');
INSERT INTO field_options (field_id, option_text, sort_order) VALUES
(@field_rating, 'Excellent', 1),
(@field_rating, 'Good', 2),
(@field_rating, 'Average', 3),
(@field_rating, 'Poor', 4);

-- Options for What did you like checkbox
SET @field_like = (SELECT id FROM form_fields WHERE form_id = @form2_id AND label = 'What did you like?');
INSERT INTO field_options (field_id, option_text, sort_order) VALUES
(@field_like, 'Customer Service', 1),
(@field_like, 'Product Quality', 2),
(@field_like, 'Price', 3),
(@field_like, 'Fast Delivery', 4);

-- Options for Recommend radio
SET @field_recommend = (SELECT id FROM form_fields WHERE form_id = @form2_id AND label = 'Would you recommend us?');
INSERT INTO field_options (field_id, option_text, sort_order) VALUES
(@field_recommend, 'Yes', 1),
(@field_recommend, 'No', 2),
(@field_recommend, 'Maybe', 3);

-- =====================================================
-- Sample Response Data (for testing admin view)
-- =====================================================
INSERT INTO form_responses (form_id, user_id) VALUES (@form1_id, 1);
SET @response1 = LAST_INSERT_ID();

INSERT INTO form_response_values (response_id, field_id, value) VALUES
(@response1, (SELECT id FROM form_fields WHERE form_id = @form1_id AND label = 'Full Name'), 'John Doe'),
(@response1, (SELECT id FROM form_fields WHERE form_id = @form1_id AND label = 'Email Address'), 'john@example.com'),
(@response1, (SELECT id FROM form_fields WHERE form_id = @form1_id AND label = 'Phone Number'), '+1 234 567 8900'),
(@response1, (SELECT id FROM form_fields WHERE form_id = @form1_id AND label = 'Position Applied For'), 'Software Developer'),
(@response1, (SELECT id FROM form_fields WHERE form_id = @form1_id AND label = 'Years of Experience'), '5'),
(@response1, (SELECT id FROM form_fields WHERE form_id = @form1_id AND label = 'Gender'), 'Male'),
(@response1, (SELECT id FROM form_fields WHERE form_id = @form1_id AND label = 'Cover Letter'), 'I am passionate about software development...'),
(@response1, (SELECT id FROM form_fields WHERE form_id = @form1_id AND label = 'Available Days'), 'Monday, Wednesday, Friday');

-- =====================================================
-- End of Schema
-- =====================================================
