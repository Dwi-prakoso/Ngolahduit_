USE `ngolahduit`;

INSERT INTO `user_profiles` (`id`, `name`, `status`, `goal`, `opening_balance`, `monthly_target`, `weekly_target`, `safe_percentage`, `warning_threshold`, `onboarding_completed`)
VALUES (1, 'User NgolahDuit', 'Mahasiswa + Freelance', '', 0, 0, 0, 10, 300000, 0)
ON DUPLICATE KEY UPDATE `id` = `id`;

INSERT IGNORE INTO `categories` (`name`, `type`, `is_default`) VALUES
('Freelance', 'income', 1),
('Allowance', 'income', 1),
('Salary', 'income', 1),
('Gift', 'income', 1),
('Other', 'income', 1);

INSERT IGNORE INTO `categories` (`name`, `type`, `is_default`) VALUES
('Food', 'expense', 1),
('Transport', 'expense', 1),
('Shopping', 'expense', 1),
('Productivity', 'expense', 1),
('Internet', 'expense', 1),
('Entertainment', 'expense', 1),
('PayLater', 'expense', 1),
('Other', 'expense', 1);
