-- cmd.exe
-- psql -h localhost -p 5432 -U postgres
-- \! chcp 1251
-- в пути использовать /
-- \i db-create.sql
-- \q

CREATE DATABASE LearningPlatform
WITH ENCODING 'UTF8'
LC_COLLATE='ru_RU.UTF-8'
LC_CTYPE='ru_RU.UTF-8'
TEMPLATE=template0;

\connect LearningPlatform

-- Коды администраторов
CREATE TABLE admin_codes (
  id UUID PRIMARY KEY NOT NULL DEFAULT gen_random_uuid(),
  code VARCHAR(4) UNIQUE NOT NULL
);

-- Организации (для проверки кодов)
CREATE TABLE organizations (
  id UUID PRIMARY KEY NOT NULL DEFAULT gen_random_uuid(),
  code VARCHAR(3) UNIQUE NOT NULL,
  name VARCHAR NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT NOW()
);

-- Пользователи
CREATE TABLE users (
  id UUID PRIMARY KEY NOT NULL DEFAULT gen_random_uuid(),
  name VARCHAR NOT NULL,
  email VARCHAR UNIQUE NOT NULL,
  password VARCHAR NOT NULL,
  user_type INTEGER NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT NOW(),
  updated_at TIMESTAMP NOT NULL DEFAULT NOW()
);

-- Связь пользователей и организаций
CREATE TABLE users_organizations (
  id UUID PRIMARY KEY NOT NULL DEFAULT gen_random_uuid(),
  user_id UUID NOT NULL,
  organization_id UUID NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT NOW(),
  CONSTRAINT fk_users_organizations_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_users_organizations_organization FOREIGN KEY (organization_id) REFERENCES organizations(id),
  CONSTRAINT uq_users_organizations_user_org UNIQUE (user_id, organization_id)
);

-- Главы блоков
CREATE TABLE chapters (
  id UUID PRIMARY KEY NOT NULL DEFAULT gen_random_uuid(),
  title VARCHAR UNIQUE NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT NOW()
);

-- Блоки тем
CREATE TABLE blocks (
  id UUID PRIMARY KEY NOT NULL DEFAULT gen_random_uuid(),
  title VARCHAR UNIQUE NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT NOW()
);

-- Связь блоков и глав 
CREATE TABLE chapter_blocks (
  id UUID PRIMARY KEY NOT NULL DEFAULT gen_random_uuid(),
  chapter_id UUID NOT NULL,
  block_id UUID NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT NOW(),
  CONSTRAINT fk_chapter_blocks_chapter FOREIGN KEY (chapter_id) REFERENCES chapters(id),
  CONSTRAINT fk_chapter_blocks_block FOREIGN KEY (block_id) REFERENCES blocks(id),
  CONSTRAINT uq_chapter_blocks_chapter_block UNIQUE (chapter_id, block_id)
);

-- Параграфы в блоках
CREATE TABLE paragraphs (
  id UUID PRIMARY KEY NOT NULL DEFAULT gen_random_uuid(),
  title VARCHAR UNIQUE NOT NULL,
  description_text VARCHAR NOT NULL,
  description_special VARCHAR,
  created_at TIMESTAMP NOT NULL DEFAULT NOW(),
  updated_at TIMESTAMP NOT NULL DEFAULT NOW()
);

-- Связь параграфов и блоков
CREATE TABLE paragraph_blocks (
  id UUID PRIMARY KEY NOT NULL DEFAULT gen_random_uuid(),
  paragraph_id UUID NOT NULL,
  block_id UUID NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT NOW(),
  CONSTRAINT fk_paragraph_blocks_paragraph FOREIGN KEY (paragraph_id) REFERENCES paragraphs(id),
  CONSTRAINT fk_paragraph_blocks_block FOREIGN KEY (block_id) REFERENCES blocks(id),
  CONSTRAINT uq_paragraph_blocks_paragraph_block UNIQUE (paragraph_id, block_id)
);

-- Тесты
CREATE TABLE tests (
  id UUID PRIMARY KEY NOT NULL DEFAULT gen_random_uuid(),
  title VARCHAR UNIQUE  NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT NOW(),
  updated_at TIMESTAMP NOT NULL DEFAULT NOW()
);

-- Связь тестов и блоков
CREATE TABLE test_blocks (
  id UUID PRIMARY KEY NOT NULL DEFAULT gen_random_uuid(),
  test_id UUID NOT NULL,
  block_id UUID NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT NOW(),
  CONSTRAINT fk_test_blocks_test FOREIGN KEY (test_id) REFERENCES tests(id),
  CONSTRAINT fk_test_blocks_block FOREIGN KEY (block_id) REFERENCES blocks(id),
  CONSTRAINT uq_test_blocks_test_block UNIQUE (test_id, block_id)
);

-- Вопросы тестов
CREATE TABLE questions (
  id UUID PRIMARY KEY NOT NULL DEFAULT gen_random_uuid(),
  text VARCHAR NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT NOW()
);

-- Варианты ответов к вопросам 
CREATE TABLE answers (
  id UUID PRIMARY KEY NOT NULL DEFAULT gen_random_uuid(),
  text VARCHAR NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT NOW()
);

-- Связь вопросов и ответов
CREATE TABLE questions_answers (
  id UUID PRIMARY KEY NOT NULL DEFAULT gen_random_uuid(),
  question_id UUID NOT NULL,
  answer_id UUID NOT NULL,
  is_correct BOOLEAN NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT NOW(),
  CONSTRAINT fk_questions_answers_question FOREIGN KEY (question_id) REFERENCES questions(id),
  CONSTRAINT fk_questions_answers_answer FOREIGN KEY (answer_id) REFERENCES answers(id),
  CONSTRAINT uq_questions_answers_question_answer UNIQUE (question_id, answer_id)
);

-- Связь вопросов и тестов
CREATE TABLE questions_tests (
  id UUID PRIMARY KEY NOT NULL DEFAULT gen_random_uuid(),
  question_id UUID NOT NULL,
  test_id UUID NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT NOW(),
  CONSTRAINT fk_questions_tests_question FOREIGN KEY (question_id) REFERENCES questions(id),
  CONSTRAINT fk_questions_tests_test FOREIGN KEY (test_id) REFERENCES tests(id),
  CONSTRAINT uq_questions_tests_question_test UNIQUE (question_id, test_id)
);

-- Ответы пользователя (выбранный вариант должен существовать в questions_answers для этого вопроса)
CREATE TABLE user_answers (
  id UUID PRIMARY KEY NOT NULL DEFAULT gen_random_uuid(),
  user_id UUID NOT NULL,
  test_question_id UUID NOT NULL,
  chosen_answer_id UUID NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT NOW(),
  CONSTRAINT fk_user_answers_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_user_answers_question_choice FOREIGN KEY (test_question_id, chosen_answer_id)
    REFERENCES questions_answers (question_id, answer_id)
);

-- Изначальные организации и коды админов
INSERT INTO organizations (code, name) VALUES ('001', 'MGPPU');
INSERT INTO admin_codes (code) VALUES ('0001');

-- Демо-пользователи
INSERT INTO users (name, email, password, user_type) VALUES ('Student', 'student@student.ru', 'student', '1');
INSERT INTO users (name, email, password, user_type) VALUES ('Teacher', 'teacher@teacher.ru', 'teacher', '2');
INSERT INTO users (name, email, password, user_type) VALUES ('admin', 'admin@admin.ru', 'admin', '3');

-- Связь этих пользователей и организаций
INSERT INTO users_organizations (user_id, organization_id) 
VALUES 
  ((SELECT id FROM users WHERE email = 'student@student.ru'), (SELECT id FROM organizations WHERE code = '001')),
  ((SELECT id FROM users WHERE email = 'teacher@teacher.ru'), (SELECT id FROM organizations WHERE code = '001')),
  ((SELECT id FROM users WHERE email = 'admin@admin.ru'), (SELECT id FROM organizations WHERE code = '001'));