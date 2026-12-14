package com.example.BugTrackingSystem.controller;

import com.example.BugTrackingSystem.model.Comment;
import com.example.BugTrackingSystem.repository.CommentRepository;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.http.HttpStatus;
import org.springframework.http.ResponseEntity;
import org.springframework.lang.NonNull;
import org.springframework.stereotype.Controller;
import org.springframework.web.bind.annotation.*;

import javax.validation.Valid;
import java.util.ArrayList;
import java.util.Date;
import java.util.List;

@RequestMapping("/comment")
@RestController
@Controller
public class CommentController {

    @Autowired
    CommentRepository commentRepository;

    @PostMapping("/addComment")
    public ResponseEntity<String> addComment(@Valid @NonNull @RequestBody Comment comment)
    {
        try{
            commentRepository.saveComment(new Comment(comment.getDescription(),comment.getBug(),comment.getUser(),comment.getTimestamp()));
            return new ResponseEntity<>("Comment added Successfully", HttpStatus.CREATED);
        }
        catch(Exception e)
        {
            System.out.println(e);
            return new ResponseEntity<>(null,HttpStatus.INTERNAL_SERVER_ERROR);
        }
    }

    @GetMapping("/AllComments")
    public ResponseEntity<List<Comment>> getAllComments()
    {
        try{
            List<Comment> comments = new ArrayList<Comment>();

            commentRepository.showAllComments().forEach(comments::add);

            if(comments.isEmpty())
            {
                return new ResponseEntity<>(HttpStatus.NO_CONTENT);
            }

            return new ResponseEntity<>(comments, HttpStatus.OK);
        }

        catch(Exception e){
            return new ResponseEntity<>(null, HttpStatus.INTERNAL_SERVER_ERROR);
        }
    }

    @GetMapping("/{comment_id}")
    public ResponseEntity<Comment> getCommentById(@PathVariable("comment_id") Long commentId)
    {
        Comment comment= commentRepository.showCommentById(commentId);

        if(comment!=null){
            return new ResponseEntity<>(comment, HttpStatus.OK);
        }
        else {
            return new ResponseEntity<>(HttpStatus.NOT_FOUND);
        }
    }

    @GetMapping("/user/{user_id}")
    public ResponseEntity<List<Comment>> getAllCommentsByUser(@PathVariable("user_id") Long userId)
    {
        try{
            List<Comment> comments = new ArrayList<Comment>();

            commentRepository.showCommentsByUserId(userId).forEach(comments::add);

            if(comments.isEmpty())
            {
                return new ResponseEntity<>(HttpStatus.NO_CONTENT);
            }
            return new ResponseEntity<>(comments, HttpStatus.OK);
        }
        catch(Exception e){
            System.out.println(e);
            return new ResponseEntity<>(null, HttpStatus.INTERNAL_SERVER_ERROR);
        }
    }

    @GetMapping("/bug/{bug_id}")
    public ResponseEntity<List<Comment>> getAllCommentsByBug(@PathVariable("bug_id") Long bugId)
    {
        try{
            List<Comment> comments = new ArrayList<Comment>();

            commentRepository.showCommentsByBugId(bugId).forEach(comments::add);

            if(comments.isEmpty())
            {
                return new ResponseEntity<>(HttpStatus.NO_CONTENT);
            }
            return new ResponseEntity<>(comments, HttpStatus.OK);
        }
        catch(Exception e){
            System.out.println(e);
            return new ResponseEntity<>(null, HttpStatus.INTERNAL_SERVER_ERROR);
        }
    }

    @PutMapping("/edit/{comment_id}")
    public ResponseEntity<String> editComment(@PathVariable("comment_id") Long commentId, @RequestBody Comment comment)
    {
        try{
            Comment _comment= commentRepository.showCommentById(commentId);
            if(_comment!=null)
            {
                String description = comment.getDescription();
                Date timestamp = comment.getTimestamp();

                _comment.setDescription(description);
                _comment.setTimestamp(timestamp);

                commentRepository.updateComment(_comment);
                return new ResponseEntity<>("Comment edited successfully",HttpStatus.OK);
            }
            else
            {
                return new ResponseEntity<>("Cannot find comment",HttpStatus.NOT_FOUND);
            }
        }
        catch (Exception e)
        {
            System.out.println(e);
            return new ResponseEntity<>(HttpStatus.INTERNAL_SERVER_ERROR);
        }
    }

    @DeleteMapping("/delete/{comment_id}")
    public ResponseEntity<String> deleteComment(@PathVariable("comment_id") Long commentId)
    {
        try {
            Comment comment = commentRepository.showCommentById(commentId);
            if (comment != null) {
                commentRepository.deleteCommentById(commentId);
                return new ResponseEntity<>("Comment deleted successfully",HttpStatus.OK);
            }
            else {
                return new ResponseEntity<>("Cannot find comment",HttpStatus.NOT_FOUND);
            }
        }
        catch(Exception e)
        {
            System.out.println(e);
            return new ResponseEntity<>(HttpStatus.INTERNAL_SERVER_ERROR);
        }
    }

    @DeleteMapping("/delete/AllComments")
    public ResponseEntity<String> deleteAllComments()
    {
        try{
            commentRepository.deleteAll();
            return new ResponseEntity<>("All comments deleted successfully",HttpStatus.OK);
        }
        catch (Exception e)
        {
            System.out.println(e);
            return new ResponseEntity<>(HttpStatus.INTERNAL_SERVER_ERROR);
        }
    }
}
