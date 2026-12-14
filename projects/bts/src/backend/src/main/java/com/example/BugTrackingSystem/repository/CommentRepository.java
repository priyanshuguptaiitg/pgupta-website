package com.example.BugTrackingSystem.repository;

import com.example.BugTrackingSystem.model.Comment;

import java.util.List;

public interface CommentRepository {
   public int saveComment(Comment comment);

   public List<Comment> showAllComments();

   Comment showCommentById(Long commentId);

   public List<Comment> showCommentsByUserId(Long userId);

   public List<Comment> showCommentsByBugId(Long bugId);

   public int updateComment(Comment comment);

   public int deleteCommentById(Long commentId);

   public int deleteAll();


}
