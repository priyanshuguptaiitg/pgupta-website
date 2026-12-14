package com.example.BugTrackingSystem.repositoryImpl;

import com.example.BugTrackingSystem.model.Comment;
import com.example.BugTrackingSystem.repository.CommentRepository;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.jdbc.core.BeanPropertyRowMapper;
import org.springframework.jdbc.core.JdbcTemplate;
import org.springframework.stereotype.Repository;

import java.util.List;

@Repository
public class CommentRepositoryImpl implements CommentRepository {
    @Autowired
    private JdbcTemplate jdbcTemplate;
    @Override
    public int saveComment(Comment comment) {
        return jdbcTemplate.update("INSERT INTO comments(description,bug_id,user_id,timestamp) VALUES(?,?,?,?)",
                new Object[] {comment.getDescription(),comment.getBug().getBugId(),
                comment.getUser().getUserId(),comment.getTimestamp()});
    }

    @Override
    public List<Comment> showAllComments() {
        return jdbcTemplate.query("SELECT * FROM comments", BeanPropertyRowMapper.newInstance(Comment.class));
    }

    @Override
    public Comment showCommentById(Long commentId)
    {
        Comment comment = jdbcTemplate.queryForObject("SELECT * FROM comments WHERE comment_id=?", BeanPropertyRowMapper.newInstance(Comment.class),commentId);
        return comment;
    }

    @Override
    public List<Comment> showCommentsByUserId(Long userId) {
        try {
            return jdbcTemplate.query("SELECT * from comments where user_id = ?", BeanPropertyRowMapper.newInstance(Comment.class), userId);
        }
        catch(Exception e)
        {
            System.out.println(e);
            return null;
        }
    }

    @Override
    public List<Comment> showCommentsByBugId(Long bugId) {
        try {
            return jdbcTemplate.query("SELECT * from comments where bug_id = ?", BeanPropertyRowMapper.newInstance(Comment.class), bugId);
        }
        catch (Exception e)
        {
            System.out.println(e);
            return null;
        }
    }

    @Override
    public int updateComment(Comment comment) {
        try {
            return jdbcTemplate.update("UPDATE comments SET description=?,timestamp=? WHERE comment_id=?",
                    new Object[]{comment.getDescription(), comment.getTimestamp(), comment.getCommentId()});
        }
         catch (Exception e)
        {
            System.out.println(e);
            return 1;
        }
    }

    @Override
    public int deleteCommentById(Long commentId) {
        return jdbcTemplate.update("DELETE FROM comments WHERE comment_id=?",commentId);
    }

    @Override
    public int deleteAll() {
        return jdbcTemplate.update("DELETE FROM comments");
    }
}
