-- Session dates are registered by the teacher after the session is held,
-- so this column must accept NULL for not-yet-held sessions.
ALTER TABLE class_session MODIFY `date` DATE NULL;
