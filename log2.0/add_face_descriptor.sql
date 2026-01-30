-- Add face_descriptor column to users table
-- We use JSON type to store the float array from face-api.js
ALTER TABLE users ADD COLUMN face_descriptor JSON DEFAULT NULL;
