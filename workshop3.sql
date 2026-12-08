INSERT INTO courses (
    levelId, title, description, weeks,
    imagePath, imgAlt, actionLink, actionTask, isFeatured
) VALUES
(
    1,
    'Web development',
    'Learning semantics, HTML5, CSS, and flexbox properties.',
    6,
    'assets/study.jpeg',
    'Student studying web development on a laptop',
    '#media',
    'View Media',
    TRUE
),
(
    2,
    'Programming Basics',
    'Variables, loops, functions, and clean problem logic.',
    7,
    'assets/study.jpeg',
    'Student coding on a laptop',
    '#guides',
    'Read Guides',
    FALSE
),
(
    1,
    'Database Systems',
    'Relational databases, relational tables, and primary keys.',
    6,
    'assets/database.png',
    'Student reviewing database tables',
    '#guides',
    'Read Guides',
    FALSE
);

INSERT INTO courseLevels (level_name) VALUES
('Beginner'),
('Intermediate');


INSERT INTO courseTopics (course_id, topic_title) VALUES
(1, 'HTML5 structure'),
(1, 'CSS Layout systems'),
(2, 'Control flow'),
(3, 'System Design'),
(3, 'Basic Queries');


SELECT c.title, c.description, c.weeks, cl.levelName, ct.topicTitle
FROM courses c 
INNER JOIN courseLevels cl ON c.levelId = cl.levelId
INNER JOIN courseTopics ct ON c.courseId = ct.courseId


SELECT c.title, c.description, c.weeks, cl.levelName, ct.topicTitle
FROM courses c 
LEFT JOIN courseLevels cl ON c.levelId = cl.levelId
LEFT JOIN courseTopics ct ON c.courseId = ct.courseId




CREATE VIEW courseOverview AS
SELECT
    c.courseId,
    c.title AS courseTitle,
    cl.levelName,
    c.weeks,
    c.isFeatured
FROM courses c 
INNER JOIN courseLevels cl ON c.levelId = cl.levelId
 


 WITH TopicCounts AS (
    SELECT 
        courseId,
        COUNT(*) AS topicCount
    FROM courseTopics
    
    GROUP BY courseId

)
SELECT
    c.title AS courseTitle,
    c.weeks,
    COALESCE(tc.topicCount, 0) AS topicCount
FROM courses c 
LEFT JOIN topicCounts tc ON c.courseId = tc.courseId

SELECT cl.levelName, c.title
FROM courseLevels cl
LEFT JOIN courses c ON cl.levelId = c.levelId;


SELECT cl.levelName, COUNT(c.courseId) AS totalCourses, SUM(c.weeks) AS totalWeeks
FROM courseLevels cl 
LEFT JOIN courses c ON  cl.levelId = c.levelId
GROUP BY cl.levelId, cl.levelName


WITH FeaturedCourses AS (
    SELECT courseId, title, weeks, levelId
    FROM courses 
    WHERE isFeatured = TRUE


)

SELECT fc.title, cl.levelName, fc.weeks
FROM FeaturedCourses fc  
INNER JOIN courseLevels cl ON fc.levelId = cl.levelId;