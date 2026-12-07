ALTER TABLE `users`
    MODIFY `email` VARCHAR(254) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
    MODIFY `password` VARCHAR(255) NULL,
    ADD COLUMN `google_subject` VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NULL,
    ADD UNIQUE KEY `users_email_unique` (`email`),
    ADD UNIQUE KEY `users_google_subject_unique` (`google_subject`);
