package com.example.BugTrackingSystem.model;

import lombok.AllArgsConstructor;
import lombok.Data;
import lombok.NoArgsConstructor;

import javax.persistence.*;
import javax.validation.constraints.NotBlank;
import javax.validation.constraints.NotNull;
import java.util.Date;

import static javax.persistence.FetchType.LAZY;
import static javax.persistence.GenerationType.IDENTITY;

@Data
@AllArgsConstructor
@NoArgsConstructor
@Entity
@Table(name = "comments")
public class Comment {
    @Id
    @GeneratedValue(strategy = IDENTITY)
    private Long commentId;

    @ManyToOne(fetch = LAZY)
    @JoinColumn(name ="bugId", referencedColumnName = "bugId")
    private Bug bug;

    @ManyToOne(fetch = LAZY)
    @JoinColumn(name ="userId", referencedColumnName = "userId")
    private User user;

    @NotBlank
    private String description;
    @NotNull
    private Date timestamp;
    public Comment(String description, Bug bug, User user, Date timestamp) {
        this.description=description;
        this.bug=bug;
        this.user=user;
        this.timestamp=timestamp;
    }
    //private url Attachment;
}
