CREATE TABLE IF NOT EXISTS jp_accounts (
  id INTEGER PRIMARY KEY AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  hash VARCHAR(255) NOT NULL,
  role VARCHAR(20) NOT NULL
);
CREATE TABLE IF NOT EXISTS jp_jobs (
  id INTEGER PRIMARY KEY AUTO_INCREMENT,
  employer INTEGER NOT NULL,
  title VARCHAR(120) NOT NULL,
  location VARCHAR(100) NOT NULL,
  industry VARCHAR(80) NOT NULL,
  kind VARCHAR(32) NOT NULL,
  salary INTEGER NOT NULL,
  description TEXT NOT NULL,
  deadline DATE NOT NULL,
  closed INTEGER NOT NULL DEFAULT 0,
  FOREIGN KEY (employer) REFERENCES jp_accounts(id)
);
CREATE TABLE IF NOT EXISTS jp_applications (
  id INTEGER PRIMARY KEY AUTO_INCREMENT,
  job INTEGER NOT NULL,
  seeker INTEGER NOT NULL,
  note TEXT NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'Applied',
  submitted DATE NOT NULL,
  UNIQUE(job, seeker),
  FOREIGN KEY (job) REFERENCES jp_jobs(id),
  FOREIGN KEY (seeker) REFERENCES jp_accounts(id)
);
CREATE TABLE IF NOT EXISTS jp_saved (
  job INTEGER NOT NULL,
  seeker INTEGER NOT NULL,
  PRIMARY KEY (job, seeker),
  FOREIGN KEY (job) REFERENCES jp_jobs(id),
  FOREIGN KEY (seeker) REFERENCES jp_accounts(id)
);
CREATE TABLE IF NOT EXISTS jp_reviews (
  id INTEGER PRIMARY KEY AUTO_INCREMENT,
  company INTEGER NOT NULL,
  seeker INTEGER NOT NULL,
  review TEXT NOT NULL,
  UNIQUE(company, seeker),
  FOREIGN KEY (company) REFERENCES jp_accounts(id),
  FOREIGN KEY (seeker) REFERENCES jp_accounts(id)
);

CREATE TABLE IF NOT EXISTS jp_account_state (
  account_id INTEGER PRIMARY KEY,
  verified INTEGER NOT NULL DEFAULT 0,
  version INTEGER NOT NULL DEFAULT 0,
  FOREIGN KEY (account_id) REFERENCES jp_accounts(id)
);
CREATE TABLE IF NOT EXISTS jp_mail_codes (
  account_id INTEGER NOT NULL,
  purpose VARCHAR(12) NOT NULL,
  digest VARCHAR(64) NOT NULL,
  expires INTEGER NOT NULL,
  PRIMARY KEY (account_id,purpose),
  FOREIGN KEY (account_id) REFERENCES jp_accounts(id)
);
