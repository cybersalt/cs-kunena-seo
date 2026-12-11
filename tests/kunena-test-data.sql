-- CS Kunena SEO local test data (csks_j6). Re-runnable: clears the forum tables first.
SET NAMES utf8mb4;
DELETE FROM jt_kunena_categories; DELETE FROM jt_kunena_topics; DELETE FROM jt_kunena_messages; DELETE FROM jt_kunena_messages_text;
DELETE FROM jt_kunena_aliases WHERE type = 'catid';
INSERT INTO jt_kunena_categories (id, parentid, name, alias, icon, icon_id, locked, accesstype, access, pubAccess, pubRecurse, adminAccess, adminRecurse, ordering, published, channels, checked_out, checked_out_time, review, allowAnonymous, postAnonymous, hits, description, headerdesc, topictemplate, class_sfx, allowPolls, topicOrdering, iconset, numTopics, numPosts, last_topic_id, last_post_id, last_post_time, params, allowRatings) VALUES
 (1, 0, 'Templates', 'template-forums', '', 0, 0, 'joomla.group', 1, 1, 1, 8, 1, 1, 1, 'THIS', 0, '1000-01-01 00:00:00', 0, 0, 0, 0, 'One area per template.', '', '', '', 0, 'lastpost', 'default', 0, 0, 0, 0, 0, '{}', 0),
 (2, 1, 'Engage', 'engage', '', 0, 0, 'joomla.group', 1, 1, 1, 8, 1, 1, 1, 'THIS', 0, '1000-01-01 00:00:00', 0, 0, 0, 0, '[url=https://www.energizethemes.com/engage]Product page[/url] · [url=https://demo.energizethemes.com/engage]Live demo[/url] Questions about the [b]Engage[/b] template: the mega menu, colours, layouts and the HikaShop edition, answered by the people who built it.', '', '', '', 0, 'lastpost', 'default', 2, 5, 2, 5, 1765400000, '{}', 0),
 (3, 1, 'Members only', 'members-only', '', 0, 0, 'joomla.group', 2, 1, 1, 8, 1, 2, 1, 'THIS', 0, '1000-01-01 00:00:00', 0, 0, 0, 0, 'Registered members only.', '', '', '', 0, 'lastpost', 'default', 1, 1, 3, 6, 1765400100, '{}', 0);
INSERT INTO jt_kunena_aliases (alias, type, item, state) VALUES ('template-forums','catid','1',1), ('engage','catid','2',1), ('members-only','catid','3',1);

INSERT INTO jt_kunena_messages (id, parent, thread, catid, name, userid, email, subject, time, ip, topic_emoticon, locked, hold, ordering, hits, moved, deleted_time, modified_by, modified_time, modified_reason) VALUES
 (1, 0, 1, 2, 'admin',  71, '', 'How do I set up the mega menu in Engage?', 1765300000, '', 0, 0, 0, 0, 0, 0, 0, 71, 1765350000, ''),
 (2, 1, 1, 2, 'tester', 77, '', 'Re: How do I set up the mega menu in Engage?', 1765310000, '', 0, 0, 0, 0, 0, 0, 0, 0, 0, ''),
 (3, 2, 1, 2, 'admin',  71, '', 'Re: How do I set up the mega menu in Engage?', 1765320000, '', 0, 0, 0, 0, 0, 0, 0, 0, 0, ''),
 (4, 3, 1, 2, 'tester', 77, '', 'Re: How do I set up the mega menu in Engage?', 1765330000, '', 0, 0, 0, 0, 0, 0, 0, 0, 0, ''),
 (7, 4, 1, 2, 'tester', 77, '', 'Re: held reply', 1765335000, '', 0, 0, 1, 0, 0, 0, 0, 0, 0, ''),
 (5, 0, 2, 2, 'tester', 77, '', 'Plain question with no image', 1765400000, '', 0, 0, 0, 0, 0, 0, 0, 0, 0, ''),
 (6, 0, 3, 3, 'admin',  71, '', 'Secret members topic', 1765400100, '', 0, 0, 0, 0, 0, 0, 0, 0, 0, '');
INSERT INTO jt_kunena_messages_text (mesid, message) VALUES
 (1, 'Someone has asked: how do I set up the mega menu in Engage?\n\n[img]https://www.energizethemes.com/images/engage-mega-menu.png[/img]\nOpen [b]Menus[/b] and pick the [i]Main Menu[/i]. See [url=https://www.energizethemes.com/engage-documentation]the Engage documentation[/url].\n[confidential]Customer licence key is ABC-123[/confidential]\n[hide]Only members see this hidden tip.[/hide]\n[code]<script>alert(1)</script>[/code]\nWatch out for </script><b>tags</b> & "quotes" in posts.'),
 (2, 'Thanks, that worked. [quote="admin"]Open Menus[/quote] One more: can the mega menu have images?'),
 (3, 'Yes. Add a [b]Module[/b] column. [img]https://www.energizethemes.com/images/mega-columns.jpg[/img]'),
 (4, '[spoiler]Spoiler text that should not show[/spoiler] Perfect, all done.'),
 (7, 'HELD REPLY MUST NOT APPEAR'),
 (5, 'Does Engage work on Joomla 6? It does.'),
 (6, 'Members only content. SECRET.');
INSERT INTO jt_kunena_topics (id, category_id, subject, icon_id, label_id, locked, hold, ordering, posts, hits, attachments, poll_id, moved_id, first_post_id, first_post_time, first_post_userid, first_post_message, first_post_guest_name, last_post_id, last_post_time, last_post_userid, last_post_message, last_post_guest_name, rating, params) VALUES
 (1, 2, 'How do I set up the mega menu in Engage?', 0, 0, 0, 0, 0, 4, 42, 0, 0, 0, 1, 1765300000, 71, 'Someone has asked: how do I set up the mega menu in Engage?', '', 4, 1765330000, 77, 'Perfect, all done.', '', 0, ''),
 (2, 2, 'Plain question with no image', 0, 0, 0, 0, 0, 1, 3, 0, 0, 0, 5, 1765400000, 77, 'Does Engage work on Joomla 6? It does.', '', 5, 1765400000, 77, 'Does Engage work on Joomla 6? It does.', '', 0, ''),
 (3, 3, 'Secret members topic', 0, 0, 0, 0, 0, 1, 1, 0, 0, 0, 6, 1765400100, 71, 'Members only content. SECRET.', '', 6, 1765400100, 71, 'Members only content. SECRET.', '', 0, '');
INSERT IGNORE INTO jt_kunena_users (userid, posts) VALUES (71, 3), (77, 3);
