-- J PREP CRM × AI Platform 初期データベース定義

CREATE EXTENSION IF NOT EXISTS "pgcrypto";

-- ユーザー
CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(50) NOT NULL DEFAULT 'staff', -- admin, manager, staff, teacher
    avatar TEXT,
    is_active BOOLEAN DEFAULT true,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

-- 世帯
CREATE TABLE IF NOT EXISTS households (
    id SERIAL PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    brand VARCHAR(50),
    school VARCHAR(100),
    notes TEXT,
    churn_risk_score DECIMAL(4,3),
    churn_risk_level VARCHAR(20), -- high, medium, low
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

-- 人物（保護者・生徒）
CREATE TABLE IF NOT EXISTS people (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    name_kana VARCHAR(100),
    type VARCHAR(20) NOT NULL DEFAULT 'student', -- student, guardian
    email VARCHAR(255),
    phone VARCHAR(20),
    birth_date DATE,
    gender VARCHAR(10),
    grade VARCHAR(20),
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

-- 世帯メンバー
CREATE TABLE IF NOT EXISTS household_members (
    id SERIAL PRIMARY KEY,
    household_id INT NOT NULL REFERENCES households(id),
    person_id INT NOT NULL REFERENCES people(id),
    relationship VARCHAR(50),
    created_at TIMESTAMP DEFAULT NOW()
);

-- コンタクト履歴
CREATE TABLE IF NOT EXISTS contact_logs (
    id SERIAL PRIMARY KEY,
    household_id INT NOT NULL REFERENCES households(id),
    user_id INT REFERENCES users(id),
    channel VARCHAR(50) NOT NULL, -- 電話, LINE, 対面, メール, Web
    content TEXT NOT NULL,
    contacted_at TIMESTAMP DEFAULT NOW(),
    created_at TIMESTAMP DEFAULT NOW()
);

-- タスク
CREATE TABLE IF NOT EXISTS tasks (
    id SERIAL PRIMARY KEY,
    household_id INT REFERENCES households(id),
    title VARCHAR(255) NOT NULL,
    due_date DATE,
    priority VARCHAR(20) DEFAULT 'medium', -- high, medium, low
    status VARCHAR(20) DEFAULT 'pending', -- pending, done
    assignee_id INT REFERENCES users(id),
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

-- リード
CREATE TABLE IF NOT EXISTS leads (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255),
    phone VARCHAR(20),
    source VARCHAR(50), -- Web, LINE, 電話, 紹介, チラシ
    brand VARCHAR(50),
    school VARCHAR(100),
    stage VARCHAR(50) DEFAULT '新規', -- 新規, 接触済み, 体験予約, 体験済み, 入塾検討, 成約, 失注
    notes TEXT,
    assignee_id INT REFERENCES users(id),
    household_id INT REFERENCES households(id),
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

-- 体験予約
CREATE TABLE IF NOT EXISTS trials (
    id SERIAL PRIMARY KEY,
    student_name VARCHAR(100) NOT NULL,
    guardian_name VARCHAR(100),
    guardian_email VARCHAR(255),
    guardian_phone VARCHAR(20),
    brand VARCHAR(50),
    school VARCHAR(100),
    trial_date DATE NOT NULL,
    status VARCHAR(50) DEFAULT '予約済み', -- 予約済み, 参加済み, キャンセル, 入塾
    day0_sent BOOLEAN DEFAULT false,
    day2_sent BOOLEAN DEFAULT false,
    day5_sent BOOLEAN DEFAULT false,
    household_id INT REFERENCES households(id),
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

-- 出席記録
CREATE TABLE IF NOT EXISTS attendances (
    id SERIAL PRIMARY KEY,
    student_id INT NOT NULL REFERENCES people(id),
    lesson_date DATE NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT '出席', -- 出席, 欠席, 振替
    notes TEXT,
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW()
);

-- ナレッジ検索履歴
CREATE TABLE IF NOT EXISTS knowledge_searches (
    id SERIAL PRIMARY KEY,
    user_id INT REFERENCES users(id),
    query TEXT NOT NULL,
    answer TEXT,
    feedback VARCHAR(20), -- helpful, not_helpful
    created_at TIMESTAMP DEFAULT NOW()
);

-- LINEコンタクト
CREATE TABLE IF NOT EXISTS line_contacts (
    id SERIAL PRIMARY KEY,
    display_name VARCHAR(100) NOT NULL,
    line_user_id VARCHAR(100),
    household_id INT REFERENCES households(id),
    status VARCHAR(50) DEFAULT '未対応', -- 未対応, 対応中, 対応済み
    last_message TEXT,
    last_message_at TIMESTAMP DEFAULT NOW(),
    created_at TIMESTAMP DEFAULT NOW()
);

-- LINEメッセージ
CREATE TABLE IF NOT EXISTS line_messages (
    id SERIAL PRIMARY KEY,
    contact_id INT NOT NULL REFERENCES line_contacts(id),
    direction VARCHAR(20) NOT NULL, -- inbound, outbound
    body TEXT NOT NULL,
    sent_by INT REFERENCES users(id),
    sent_at TIMESTAMP DEFAULT NOW()
);

-- 監査ログ
CREATE TABLE IF NOT EXISTS audit_logs (
    id SERIAL PRIMARY KEY,
    user_id INT REFERENCES users(id),
    action VARCHAR(100) NOT NULL,
    target VARCHAR(100),
    detail TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT NOW()
);

-- ============================================================
-- サンプルデータ
-- ============================================================

-- 管理者ユーザー (パスワード: admin1234)
INSERT INTO users (name, email, password_hash, role) VALUES
('管理者 山田', 'admin@jprep.jp', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('校舎長 佐藤', 'manager@jprep.jp', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'manager'),
('スタッフ 田中', 'staff@jprep.jp', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff')
ON CONFLICT (email) DO NOTHING;

-- 世帯
INSERT INTO households (name, brand, school, churn_risk_score, churn_risk_level, notes) VALUES
('田中 世帯', 'J PREP', '渋谷校', 0.87, 'high', '欠席多め。要フォロー'),
('鈴木 世帯', 'Sunnyside', '自由が丘校', 0.65, 'medium', '振替未消化2回'),
('佐藤 世帯', 'Kids A+', '中目黒校', 0.21, 'low', '順調'),
('山田 世帯', 'J PREP', '新宿校', 0.78, 'high', '保護者面談未実施'),
('伊藤 世帯', 'J PREP', '渋谷校', 0.45, 'medium', NULL),
('渡辺 世帯', 'Kids A+', '中目黒校', 0.12, 'low', NULL),
('中村 世帯', 'Sunnyside', '自由が丘校', 0.33, 'low', NULL),
('小林 世帯', 'J PREP', '二子玉川校', 0.72, 'high', '退塾意向あり'),
('加藤 世帯', 'J PREP', '渋谷校', 0.55, 'medium', NULL),
('吉田 世帯', 'Kids A+', '中目黒校', 0.18, 'low', NULL);

-- 人物
INSERT INTO people (name, name_kana, type, email, phone, grade) VALUES
('田中 花子', 'タナカ ハナコ', 'student', NULL, NULL, '中学2年'),
('田中 一郎（保護者）', 'タナカ イチロウ', 'guardian', 'tanaka@example.com', '090-1111-2222', NULL),
('鈴木 太郎', 'スズキ タロウ', 'student', NULL, NULL, '年長'),
('鈴木 和子（保護者）', 'スズキ カズコ', 'guardian', 'suzuki@example.com', '090-3333-4444', NULL),
('佐藤 美咲', 'サトウ ミサキ', 'student', NULL, NULL, '小学2年'),
('山田 健一', 'ヤマダ ケンイチ', 'student', NULL, NULL, '高校1年');

-- 世帯メンバー
INSERT INTO household_members (household_id, person_id, relationship) VALUES
(1, 1, '生徒'), (1, 2, '保護者'),
(2, 3, '生徒'), (2, 4, '保護者'),
(3, 5, '生徒'),
(4, 6, '生徒');

-- コンタクト履歴
INSERT INTO contact_logs (household_id, user_id, channel, content, contacted_at) VALUES
(1, 1, 'LINE', '体験後フォローコール実施。入塾検討中とのこと。', NOW() - INTERVAL '5 days'),
(1, 2, '電話', '保護者より欠席連絡あり。振替を提案。', NOW() - INTERVAL '3 days'),
(1, 1, 'LINE', '振替日程確認メッセージ送信。', NOW() - INTERVAL '1 day'),
(2, 2, '対面', '受付にて欠席手続き。', NOW() - INTERVAL '7 days'),
(4, 1, 'LINE', '保護者から料金に関する問い合わせ。', NOW() - INTERVAL '2 days');

-- タスク
INSERT INTO tasks (household_id, title, due_date, priority, assignee_id, status) VALUES
(1, '保護者面談の設定', CURRENT_DATE + 1, 'high', 1, 'pending'),
(2, '欠席リマインドLINE送信', CURRENT_DATE, 'medium', 2, 'pending'),
(4, '退塾リスク対応・NBA確認', CURRENT_DATE + 2, 'high', 1, 'pending'),
(8, '保護者アンケート送付', CURRENT_DATE + 3, 'medium', 2, 'pending');

-- リード
INSERT INTO leads (name, email, phone, source, brand, school, stage) VALUES
('新規 リード1', 'lead1@example.com', '090-0001-0001', 'Web', 'J PREP', '渋谷校', '新規'),
('新規 リード2', 'lead2@example.com', '090-0002-0002', 'LINE', 'Kids A+', '中目黒校', '接触済み'),
('体験予約 山口', 'yamaguchi@example.com', '090-0003-0003', '紹介', 'J PREP', '新宿校', '体験予約'),
('体験済み 松本', 'matsumoto@example.com', '090-0004-0004', 'Web', 'Sunnyside', '自由が丘校', '体験済み'),
('検討中 井上', 'inoue@example.com', '090-0005-0005', '電話', 'J PREP', '渋谷校', '入塾検討'),
('成約 木村', 'kimura@example.com', '090-0006-0006', 'Web', 'J PREP', '二子玉川校', '成約'),
('失注 林', 'hayashi@example.com', '090-0007-0007', 'チラシ', 'Kids A+', '中目黒校', '失注'),
('新規 清水', 'shimizu@example.com', '090-0008-0008', 'Web', 'J PREP', '新宿校', '新規');

-- 体験予約
INSERT INTO trials (student_name, guardian_name, guardian_email, guardian_phone, brand, school, trial_date, status, day0_sent, day2_sent) VALUES
('体験 山口 次郎', '山口 花子', 'yamaguchi@example.com', '090-1234-5678', 'J PREP', '渋谷校', CURRENT_DATE + 3, '予約済み', false, false),
('体験 松本 美花', '松本 和子', 'matsumoto@example.com', '090-2345-6789', 'Kids A+', '中目黒校', CURRENT_DATE - 2, '参加済み', true, true),
('体験 高橋 翔', '高橋 一男', 'takahashi@example.com', '090-3456-7890', 'Sunnyside', '自由が丘校', CURRENT_DATE - 5, '参加済み', true, true),
('体験 阿部 さくら', '阿部 由美', 'abe@example.com', '090-4567-8901', 'J PREP', '新宿校', CURRENT_DATE + 7, '予約済み', false, false);

-- 出席記録
INSERT INTO attendances (student_id, lesson_date, status) VALUES
(1, CURRENT_DATE - 14, '出席'),
(1, CURRENT_DATE - 7, '欠席'),
(1, CURRENT_DATE - 2, '欠席'),
(1, CURRENT_DATE, '欠席'),
(3, CURRENT_DATE - 14, '出席'),
(3, CURRENT_DATE - 7, '振替'),
(3, CURRENT_DATE, '出席'),
(5, CURRENT_DATE - 7, '出席'),
(5, CURRENT_DATE, '出席');

-- LINEコンタクト
INSERT INTO line_contacts (display_name, line_user_id, household_id, status, last_message, last_message_at) VALUES
('田中 花子（保護者）', 'U001', 1, '対応中', '欠席の件について相談したいです', NOW() - INTERVAL '2 hours'),
('鈴木 和子（保護者）', 'U002', 2, '未対応', '振替の予約をしたいのですが', NOW() - INTERVAL '5 hours'),
('新規 問い合わせ', 'U003', NULL, '未対応', '体験授業について教えてください', NOW() - INTERVAL '1 day'),
('伊藤 裕子', 'U004', 5, '対応済み', 'ありがとうございました', NOW() - INTERVAL '2 days'),
('渡辺 美咲', 'U005', 6, '未対応', '料金について知りたいです', NOW() - INTERVAL '3 hours');

-- LINEメッセージ
INSERT INTO line_messages (contact_id, direction, body, sent_at) VALUES
(1, 'inbound', '先週から娘が欠席してしまっています。', NOW() - INTERVAL '3 hours'),
(1, 'outbound', '田中様、ご連絡ありがとうございます。娘さんのご様子はいかがでしょうか？振替授業のご案内をさせていただきます。', NOW() - INTERVAL '2 hours 30 minutes'),
(1, 'inbound', '欠席の件について相談したいです', NOW() - INTERVAL '2 hours'),
(2, 'inbound', '振替の予約をしたいのですが', NOW() - INTERVAL '5 hours'),
(3, 'inbound', '体験授業について教えてください', NOW() - INTERVAL '1 day'),
(5, 'inbound', '料金について知りたいです', NOW() - INTERVAL '3 hours');

-- 監査ログ
INSERT INTO audit_logs (user_id, action, target, detail) VALUES
(1, 'PII閲覧', '田中 花子', '生徒個人情報を閲覧'),
(1, 'ログイン', 'システム', '管理者ログイン'),
(2, 'データエクスポート', 'リード一覧', 'CSVエクスポート実行'),
(2, 'ログイン', 'システム', '校舎長ログイン'),
(3, 'PII閲覧', '鈴木 和子', '保護者連絡先を閲覧');