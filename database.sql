USE [DLSU]
GO
/****** Object:  Table [dbo].[KORT_Bookings]    Script Date: 04/12/2026 12:09:10 am ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE TABLE [dbo].[KORT_Bookings](
	[booking_id] [int] IDENTITY(1,1) NOT NULL,
	[receipt_no] [varchar](30) NOT NULL,
	[user_id] [int] NOT NULL,
	[court_id] [int] NOT NULL,
	[booking_date] [date] NOT NULL,
	[start_time] [time](7) NOT NULL,
	[end_time] [time](7) NOT NULL,
	[total_amount] [decimal](10, 2) NOT NULL,
	[status] [varchar](20) NULL,
	[created_at] [datetime] NULL,
PRIMARY KEY CLUSTERED 
(
	[booking_id] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, IGNORE_DUP_KEY = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
) ON [PRIMARY]
GO
/****** Object:  Table [dbo].[KORT_CourtBlocks]    Script Date: 04/12/2026 12:09:10 am ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE TABLE [dbo].[KORT_CourtBlocks](
	[block_id] [int] IDENTITY(1,1) NOT NULL,
	[court_id] [int] NOT NULL,
	[block_date] [date] NOT NULL,
	[start_time] [time](7) NOT NULL,
	[end_time] [time](7) NOT NULL,
	[reason] [varchar](150) NOT NULL,
	[created_at] [datetime] NULL,
PRIMARY KEY CLUSTERED 
(
	[block_id] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, IGNORE_DUP_KEY = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
) ON [PRIMARY]
GO
/****** Object:  Table [dbo].[KORT_Courts]    Script Date: 04/12/2026 12:09:10 am ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE TABLE [dbo].[KORT_Courts](
	[court_id] [int] IDENTITY(1,1) NOT NULL,
	[venue_id] [int] NOT NULL,
	[court_name] [varchar](100) NOT NULL,
	[sport_type] [varchar](30) NOT NULL,
	[hourly_rate] [decimal](10, 2) NOT NULL,
	[open_time] [time](7) NOT NULL,
	[close_time] [time](7) NOT NULL,
	[court_image] [varchar](255) NULL,
	[status] [varchar](20) NULL,
PRIMARY KEY CLUSTERED 
(
	[court_id] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, IGNORE_DUP_KEY = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
) ON [PRIMARY]
GO
/****** Object:  Table [dbo].[KORT_OpenPlayRegistrations]    Script Date: 04/12/2026 12:09:10 am ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE TABLE [dbo].[KORT_OpenPlayRegistrations](
	[reg_id] [int] IDENTITY(1,1) NOT NULL,
	[receipt_no] [varchar](30) NOT NULL,
	[session_id] [int] NOT NULL,
	[user_id] [int] NOT NULL,
	[slots_booked] [int] NOT NULL,
	[total_fee] [decimal](10, 2) NOT NULL,
	[status] [varchar](20) NULL,
	[joined_at] [datetime] NULL,
PRIMARY KEY CLUSTERED 
(
	[reg_id] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, IGNORE_DUP_KEY = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
) ON [PRIMARY]
GO
/****** Object:  Table [dbo].[KORT_OpenPlaySessions]    Script Date: 04/12/2026 12:09:10 am ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE TABLE [dbo].[KORT_OpenPlaySessions](
	[session_id] [int] IDENTITY(1,1) NOT NULL,
	[court_id] [int] NOT NULL,
	[manager_id] [int] NOT NULL,
	[title] [varchar](120) NOT NULL,
	[session_date] [date] NOT NULL,
	[start_time] [time](7) NOT NULL,
	[end_time] [time](7) NOT NULL,
	[max_slots] [int] NOT NULL,
	[fee_per_slot] [decimal](10, 2) NOT NULL,
	[skill_level] [varchar](20) NULL,
	[status] [varchar](20) NULL,
	[created_at] [datetime] NULL,
PRIMARY KEY CLUSTERED 
(
	[session_id] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, IGNORE_DUP_KEY = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
) ON [PRIMARY]
GO
/****** Object:  Table [dbo].[KORT_Users]    Script Date: 04/12/2026 12:09:10 am ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE TABLE [dbo].[KORT_Users](
	[user_id] [int] IDENTITY(1,1) NOT NULL,
	[full_name] [varchar](100) NOT NULL,
	[email] [varchar](120) NOT NULL,
	[password_hash] [varchar](255) NOT NULL,
	[role] [varchar](20) NOT NULL,
	[avatar] [varchar](255) NULL,
	[preferred_sport] [varchar](50) NULL,
	[skill_level] [varchar](20) NULL,
	[created_at] [datetime] NULL,
PRIMARY KEY CLUSTERED 
(
	[user_id] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, IGNORE_DUP_KEY = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
) ON [PRIMARY]
GO
/****** Object:  Table [dbo].[KORT_Venues]    Script Date: 04/12/2026 12:09:10 am ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE TABLE [dbo].[KORT_Venues](
	[venue_id] [int] IDENTITY(1,1) NOT NULL,
	[manager_id] [int] NOT NULL,
	[venue_name] [varchar](120) NOT NULL,
	[location] [varchar](150) NOT NULL,
	[description] [varchar](max) NULL,
	[venue_image] [varchar](255) NULL,
	[created_at] [datetime] NULL,
PRIMARY KEY CLUSTERED 
(
	[venue_id] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, IGNORE_DUP_KEY = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
) ON [PRIMARY] TEXTIMAGE_ON [PRIMARY]
GO
SET IDENTITY_INSERT [dbo].[KORT_Bookings] ON 

INSERT [dbo].[KORT_Bookings] ([booking_id], [receipt_no], [user_id], [court_id], [booking_date], [start_time], [end_time], [total_amount], [status], [created_at]) VALUES (1, N'KRT-20261118-001', 2, 1, CAST(N'2026-11-18' AS Date), CAST(N'18:00:00' AS Time), CAST(N'20:00:00' AS Time), CAST(1300.00 AS Decimal(10, 2)), N'Completed', CAST(N'2026-11-27T20:19:53.910' AS DateTime))
INSERT [dbo].[KORT_Bookings] ([booking_id], [receipt_no], [user_id], [court_id], [booking_date], [start_time], [end_time], [total_amount], [status], [created_at]) VALUES (2, N'KRT-20261205-002', 2, 2, CAST(N'2026-12-05' AS Date), CAST(N'17:00:00' AS Time), CAST(N'19:00:00' AS Time), CAST(1000.00 AS Decimal(10, 2)), N'Cancelled', CAST(N'2026-11-27T20:19:53.910' AS DateTime))
INSERT [dbo].[KORT_Bookings] ([booking_id], [receipt_no], [user_id], [court_id], [booking_date], [start_time], [end_time], [total_amount], [status], [created_at]) VALUES (3, N'KRT-20261208-003', 3, 3, CAST(N'2026-12-08' AS Date), CAST(N'08:00:00' AS Time), CAST(N'10:00:00' AS Time), CAST(1900.00 AS Decimal(10, 2)), N'Confirmed', CAST(N'2026-11-27T20:19:53.910' AS DateTime))
INSERT [dbo].[KORT_Bookings] ([booking_id], [receipt_no], [user_id], [court_id], [booking_date], [start_time], [end_time], [total_amount], [status], [created_at]) VALUES (4, N'KRT-20261127-3A2DD', 2, 1, CAST(N'2026-11-27' AS Date), CAST(N'10:00:00' AS Time), CAST(N'11:00:00' AS Time), CAST(500.00 AS Decimal(10, 2)), N'Cancelled', CAST(N'2026-11-27T21:57:44.500' AS DateTime))
INSERT [dbo].[KORT_Bookings] ([booking_id], [receipt_no], [user_id], [court_id], [booking_date], [start_time], [end_time], [total_amount], [status], [created_at]) VALUES (5, N'KRT-20261127-62843', 2, 1, CAST(N'2026-11-27' AS Date), CAST(N'14:00:00' AS Time), CAST(N'15:00:00' AS Time), CAST(500.00 AS Decimal(10, 2)), N'Completed', CAST(N'2026-11-27T21:59:12.057' AS DateTime))
INSERT [dbo].[KORT_Bookings] ([booking_id], [receipt_no], [user_id], [court_id], [booking_date], [start_time], [end_time], [total_amount], [status], [created_at]) VALUES (6, N'KRT-20261203-254AD', 2, 3, CAST(N'2026-12-03' AS Date), CAST(N'07:00:00' AS Time), CAST(N'08:00:00' AS Time), CAST(900.00 AS Decimal(10, 2)), N'Confirmed', CAST(N'2026-12-03T23:20:35.863' AS DateTime))
SET IDENTITY_INSERT [dbo].[KORT_Bookings] OFF
GO
SET IDENTITY_INSERT [dbo].[KORT_CourtBlocks] ON 

INSERT [dbo].[KORT_CourtBlocks] ([block_id], [court_id], [block_date], [start_time], [end_time], [reason], [created_at]) VALUES (1, 1, CAST(N'2026-12-06' AS Date), CAST(N'08:00:00' AS Time), CAST(N'12:00:00' AS Time), N'Court Surface Resealing & Net Calibration', CAST(N'2026-11-27T20:19:53.910' AS DateTime))
INSERT [dbo].[KORT_CourtBlocks] ([block_id], [court_id], [block_date], [start_time], [end_time], [reason], [created_at]) VALUES (2, 3, CAST(N'2026-12-03' AS Date), CAST(N'08:00:00' AS Time), CAST(N'09:00:00' AS Time), N'Holiday', CAST(N'2026-12-03T22:17:58.673' AS DateTime))
SET IDENTITY_INSERT [dbo].[KORT_CourtBlocks] OFF
GO
SET IDENTITY_INSERT [dbo].[KORT_Courts] ON 

INSERT [dbo].[KORT_Courts] ([court_id], [venue_id], [court_name], [sport_type], [hourly_rate], [open_time], [close_time], [court_image], [status]) VALUES (1, 1, N'The Zone - Pickleball Court 1', N'Pickleball', CAST(500.00 AS Decimal(10, 2)), CAST(N'06:00:00' AS Time), CAST(N'22:00:00' AS Time), N'https://images.unsplash.com/photo-1626224583764-f87db24ac4ea?auto=format&fit=crop&w=900&q=80', N'Active')
INSERT [dbo].[KORT_Courts] ([court_id], [venue_id], [court_name], [sport_type], [hourly_rate], [open_time], [close_time], [court_image], [status]) VALUES (2, 1, N'The Zone - Badminton Court 4', N'Badminton', CAST(500.00 AS Decimal(10, 2)), CAST(N'06:00:00' AS Time), CAST(N'22:00:00' AS Time), N'https://images.unsplash.com/photo-1613918431703-aa50889e3be9?auto=format&fit=crop&w=900&q=80', N'Active')
INSERT [dbo].[KORT_Courts] ([court_id], [venue_id], [court_name], [sport_type], [hourly_rate], [open_time], [close_time], [court_image], [status]) VALUES (3, 2, N'Makati Sports Club - Tennis Court 1', N'Tennis', CAST(900.00 AS Decimal(10, 2)), CAST(N'06:00:00' AS Time), CAST(N'21:00:00' AS Time), N'https://images.unsplash.com/photo-1554068865-24cecd4e34b8?auto=format&fit=crop&w=900&q=80', N'Active')
INSERT [dbo].[KORT_Courts] ([court_id], [venue_id], [court_name], [sport_type], [hourly_rate], [open_time], [close_time], [court_image], [status]) VALUES (4, 3, N'YMCA Makati - FIBA Main Court', N'Basketball', CAST(2000.00 AS Decimal(10, 2)), CAST(N'07:00:00' AS Time), CAST(N'23:00:00' AS Time), N'https://images.unsplash.com/photo-1546519638-68e109498ffc?auto=format&fit=crop&w=900&q=80', N'Active')
SET IDENTITY_INSERT [dbo].[KORT_Courts] OFF
GO
SET IDENTITY_INSERT [dbo].[KORT_OpenPlayRegistrations] ON 

INSERT [dbo].[KORT_OpenPlayRegistrations] ([reg_id], [receipt_no], [session_id], [user_id], [slots_booked], [total_fee], [status], [joined_at]) VALUES (1, N'KRT-OP-20261120-01', 4, 2, 1, CAST(250.00 AS Decimal(10, 2)), N'Joined', CAST(N'2026-11-27T20:19:53.910' AS DateTime))
INSERT [dbo].[KORT_OpenPlayRegistrations] ([reg_id], [receipt_no], [session_id], [user_id], [slots_booked], [total_fee], [status], [joined_at]) VALUES (2, N'KRT-OP-20261206-02', 1, 2, 2, CAST(500.00 AS Decimal(10, 2)), N'Cancelled', CAST(N'2026-11-27T20:19:53.910' AS DateTime))
INSERT [dbo].[KORT_OpenPlayRegistrations] ([reg_id], [receipt_no], [session_id], [user_id], [slots_booked], [total_fee], [status], [joined_at]) VALUES (3, N'KRT-OP-20261206-03', 1, 3, 1, CAST(250.00 AS Decimal(10, 2)), N'Joined', CAST(N'2026-11-27T20:19:53.910' AS DateTime))
INSERT [dbo].[KORT_OpenPlayRegistrations] ([reg_id], [receipt_no], [session_id], [user_id], [slots_booked], [total_fee], [status], [joined_at]) VALUES (4, N'KRT-OP-20261209-04', 2, 3, 1, CAST(220.00 AS Decimal(10, 2)), N'Joined', CAST(N'2026-11-27T20:19:53.910' AS DateTime))
INSERT [dbo].[KORT_OpenPlayRegistrations] ([reg_id], [receipt_no], [session_id], [user_id], [slots_booked], [total_fee], [status], [joined_at]) VALUES (5, N'KRT-OP-20261209-05', 2, 5, 2, CAST(440.00 AS Decimal(10, 2)), N'Joined', CAST(N'2026-11-27T20:19:53.910' AS DateTime))
INSERT [dbo].[KORT_OpenPlayRegistrations] ([reg_id], [receipt_no], [session_id], [user_id], [slots_booked], [total_fee], [status], [joined_at]) VALUES (6, N'KRT-OP-20261211-06', 3, 4, 1, CAST(300.00 AS Decimal(10, 2)), N'Joined', CAST(N'2026-11-27T20:19:53.910' AS DateTime))
INSERT [dbo].[KORT_OpenPlayRegistrations] ([reg_id], [receipt_no], [session_id], [user_id], [slots_booked], [total_fee], [status], [joined_at]) VALUES (7, N'KRT-OP-20261127-54880', 1, 2, 1, CAST(250.00 AS Decimal(10, 2)), N'Cancelled', CAST(N'2026-11-27T22:24:26.890' AS DateTime))
INSERT [dbo].[KORT_OpenPlayRegistrations] ([reg_id], [receipt_no], [session_id], [user_id], [slots_booked], [total_fee], [status], [joined_at]) VALUES (8, N'KRT-OP-20261127-0B9F4', 3, 2, 1, CAST(300.00 AS Decimal(10, 2)), N'Cancelled', CAST(N'2026-11-27T22:27:23.647' AS DateTime))
INSERT [dbo].[KORT_OpenPlayRegistrations] ([reg_id], [receipt_no], [session_id], [user_id], [slots_booked], [total_fee], [status], [joined_at]) VALUES (9, N'KRT-OP-20261203-4361D', 2, 2, 1, CAST(220.00 AS Decimal(10, 2)), N'Cancelled', CAST(N'2026-12-03T22:13:47.160' AS DateTime))
INSERT [dbo].[KORT_OpenPlayRegistrations] ([reg_id], [receipt_no], [session_id], [user_id], [slots_booked], [total_fee], [status], [joined_at]) VALUES (10, N'KRT-OP-20261203-3A1F5', 1, 2, 1, CAST(250.00 AS Decimal(10, 2)), N'Joined', CAST(N'2026-12-03T23:21:52.850' AS DateTime))
SET IDENTITY_INSERT [dbo].[KORT_OpenPlayRegistrations] OFF
GO
SET IDENTITY_INSERT [dbo].[KORT_OpenPlaySessions] ON 

INSERT [dbo].[KORT_OpenPlaySessions] ([session_id], [court_id], [manager_id], [title], [session_date], [start_time], [end_time], [max_slots], [fee_per_slot], [skill_level], [status], [created_at]) VALUES (1, 1, 1, N'Evening Pickleball Social Rally', CAST(N'2026-12-06' AS Date), CAST(N'18:00:00' AS Time), CAST(N'21:00:00' AS Time), 8, CAST(250.00 AS Decimal(10, 2)), N'All Levels', N'Open', CAST(N'2026-11-27T20:19:53.910' AS DateTime))
INSERT [dbo].[KORT_OpenPlaySessions] ([session_id], [court_id], [manager_id], [title], [session_date], [start_time], [end_time], [max_slots], [fee_per_slot], [skill_level], [status], [created_at]) VALUES (2, 2, 1, N'Midweek Badminton Doubles Queue', CAST(N'2026-12-09' AS Date), CAST(N'19:00:00' AS Time), CAST(N'21:00:00' AS Time), 10, CAST(220.00 AS Decimal(10, 2)), N'Intermediate', N'Open', CAST(N'2026-11-27T20:19:53.910' AS DateTime))
INSERT [dbo].[KORT_OpenPlaySessions] ([session_id], [court_id], [manager_id], [title], [session_date], [start_time], [end_time], [max_slots], [fee_per_slot], [skill_level], [status], [created_at]) VALUES (3, 4, 1, N'Friday 5v5 Full-Court Run', CAST(N'2026-12-11' AS Date), CAST(N'20:00:00' AS Time), CAST(N'22:00:00' AS Time), 15, CAST(300.00 AS Decimal(10, 2)), N'Intermediate', N'Open', CAST(N'2026-11-27T20:19:53.910' AS DateTime))
INSERT [dbo].[KORT_OpenPlaySessions] ([session_id], [court_id], [manager_id], [title], [session_date], [start_time], [end_time], [max_slots], [fee_per_slot], [skill_level], [status], [created_at]) VALUES (4, 1, 1, N'November Dawn Dink Session', CAST(N'2026-11-20' AS Date), CAST(N'07:00:00' AS Time), CAST(N'09:00:00' AS Time), 8, CAST(250.00 AS Decimal(10, 2)), N'All Levels', N'Open', CAST(N'2026-11-27T20:19:53.910' AS DateTime))
SET IDENTITY_INSERT [dbo].[KORT_OpenPlaySessions] OFF
GO
SET IDENTITY_INSERT [dbo].[KORT_Users] ON 

INSERT [dbo].[KORT_Users] ([user_id], [full_name], [email], [password_hash], [role], [avatar], [preferred_sport], [skill_level], [created_at]) VALUES (1, N'Kenji Takahashi', N'manager@kort.ph', N'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', N'manager', N'default.png', N'Pickleball', N'Advanced', CAST(N'2026-11-27T20:19:53.903' AS DateTime))
INSERT [dbo].[KORT_Users] ([user_id], [full_name], [email], [password_hash], [role], [avatar], [preferred_sport], [skill_level], [created_at]) VALUES (2, N'Enzo Tuazon', N'player@kort.ph', N'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', N'player', N'default.png', N'Pickleball', N'Intermediate', CAST(N'2026-11-27T20:19:53.903' AS DateTime))
INSERT [dbo].[KORT_Users] ([user_id], [full_name], [email], [password_hash], [role], [avatar], [preferred_sport], [skill_level], [created_at]) VALUES (3, N'Hana Sato', N'hana@kort.ph', N'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', N'player', N'default.png', N'Badminton', N'Advanced', CAST(N'2026-11-27T20:19:53.903' AS DateTime))
INSERT [dbo].[KORT_Users] ([user_id], [full_name], [email], [password_hash], [role], [avatar], [preferred_sport], [skill_level], [created_at]) VALUES (4, N'Liam Santos', N'liam@kort.ph', N'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', N'player', N'default.png', N'Basketball', N'Intermediate', CAST(N'2026-11-27T20:19:53.903' AS DateTime))
INSERT [dbo].[KORT_Users] ([user_id], [full_name], [email], [password_hash], [role], [avatar], [preferred_sport], [skill_level], [created_at]) VALUES (5, N'Chloe Cruz', N'chloe@kort.ph', N'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', N'player', N'default.png', N'Tennis', N'Beginner', CAST(N'2026-11-27T20:19:53.903' AS DateTime))
SET IDENTITY_INSERT [dbo].[KORT_Users] OFF
GO
SET IDENTITY_INSERT [dbo].[KORT_Venues] ON 

INSERT [dbo].[KORT_Venues] ([venue_id], [manager_id], [venue_name], [location], [description], [venue_image], [created_at]) VALUES (1, 1, N'The Zone Sports Center', N'Bel-Air, Makati', N'Indoor multi-sport complex along Malugay St. featuring dedicated pickleball and badminton courts for private rentals and open play.', N'https://images.unsplash.com/photo-1626224583764-f87db24ac4ea?auto=format&fit=crop&w=1000&q=80', CAST(N'2026-11-27T20:19:53.910' AS DateTime))
INSERT [dbo].[KORT_Venues] ([venue_id], [manager_id], [venue_name], [location], [description], [venue_image], [created_at]) VALUES (2, 1, N'Makati Sports Club', N'Salcedo Village, Makati', N'Established sports club along L.P. Leviste St. offering well-maintained racket courts for casual matches and competitive play.', N'https://images.unsplash.com/photo-1554068865-24cecd4e34b8?auto=format&fit=crop&w=1000&q=80', CAST(N'2026-11-27T20:19:53.910' AS DateTime))
INSERT [dbo].[KORT_Venues] ([venue_id], [manager_id], [venue_name], [location], [description], [venue_image], [created_at]) VALUES (3, 1, N'YMCA of Makati', N'San Antonio, Makati', N'FIBA-standard indoor hardwood basketball gym along Sacred Heart St. available for team runs, corporate games, and open play.', N'https://images.unsplash.com/photo-1546519638-68e109498ffc?auto=format&fit=crop&w=1000&q=80', CAST(N'2026-11-27T20:19:53.910' AS DateTime))
SET IDENTITY_INSERT [dbo].[KORT_Venues] OFF
GO
SET ANSI_PADDING ON
GO
/****** Object:  Index [UQ__KORT_Boo__91F55A452F371BE0]    Script Date: 04/12/2026 12:09:10 am ******/
ALTER TABLE [dbo].[KORT_Bookings] ADD UNIQUE NONCLUSTERED 
(
	[receipt_no] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, SORT_IN_TEMPDB = OFF, IGNORE_DUP_KEY = OFF, ONLINE = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
GO
SET ANSI_PADDING ON
GO
/****** Object:  Index [UQ__KORT_Ope__91F55A451704F98E]    Script Date: 04/12/2026 12:09:10 am ******/
ALTER TABLE [dbo].[KORT_OpenPlayRegistrations] ADD UNIQUE NONCLUSTERED 
(
	[receipt_no] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, SORT_IN_TEMPDB = OFF, IGNORE_DUP_KEY = OFF, ONLINE = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
GO
SET ANSI_PADDING ON
GO
/****** Object:  Index [UQ__KORT_Use__AB6E616413593641]    Script Date: 04/12/2026 12:09:10 am ******/
ALTER TABLE [dbo].[KORT_Users] ADD UNIQUE NONCLUSTERED 
(
	[email] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, SORT_IN_TEMPDB = OFF, IGNORE_DUP_KEY = OFF, ONLINE = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
GO
ALTER TABLE [dbo].[KORT_Bookings] ADD  DEFAULT ('Confirmed') FOR [status]
GO
ALTER TABLE [dbo].[KORT_Bookings] ADD  DEFAULT (getdate()) FOR [created_at]
GO
ALTER TABLE [dbo].[KORT_CourtBlocks] ADD  DEFAULT (getdate()) FOR [created_at]
GO
ALTER TABLE [dbo].[KORT_Courts] ADD  DEFAULT ('06:00:00') FOR [open_time]
GO
ALTER TABLE [dbo].[KORT_Courts] ADD  DEFAULT ('22:00:00') FOR [close_time]
GO
ALTER TABLE [dbo].[KORT_Courts] ADD  DEFAULT ('Active') FOR [status]
GO
ALTER TABLE [dbo].[KORT_OpenPlayRegistrations] ADD  DEFAULT ((1)) FOR [slots_booked]
GO
ALTER TABLE [dbo].[KORT_OpenPlayRegistrations] ADD  DEFAULT ('Joined') FOR [status]
GO
ALTER TABLE [dbo].[KORT_OpenPlayRegistrations] ADD  DEFAULT (getdate()) FOR [joined_at]
GO
ALTER TABLE [dbo].[KORT_OpenPlaySessions] ADD  DEFAULT ('All Levels') FOR [skill_level]
GO
ALTER TABLE [dbo].[KORT_OpenPlaySessions] ADD  DEFAULT ('Open') FOR [status]
GO
ALTER TABLE [dbo].[KORT_OpenPlaySessions] ADD  DEFAULT (getdate()) FOR [created_at]
GO
ALTER TABLE [dbo].[KORT_Users] ADD  DEFAULT ('player') FOR [role]
GO
ALTER TABLE [dbo].[KORT_Users] ADD  DEFAULT ('default.png') FOR [avatar]
GO
ALTER TABLE [dbo].[KORT_Users] ADD  DEFAULT ('Pickleball') FOR [preferred_sport]
GO
ALTER TABLE [dbo].[KORT_Users] ADD  DEFAULT ('Intermediate') FOR [skill_level]
GO
ALTER TABLE [dbo].[KORT_Users] ADD  DEFAULT (getdate()) FOR [created_at]
GO
ALTER TABLE [dbo].[KORT_Venues] ADD  DEFAULT (getdate()) FOR [created_at]
GO
ALTER TABLE [dbo].[KORT_Bookings]  WITH CHECK ADD FOREIGN KEY([court_id])
REFERENCES [dbo].[KORT_Courts] ([court_id])
ON DELETE CASCADE
GO
ALTER TABLE [dbo].[KORT_Bookings]  WITH CHECK ADD FOREIGN KEY([user_id])
REFERENCES [dbo].[KORT_Users] ([user_id])
GO
ALTER TABLE [dbo].[KORT_CourtBlocks]  WITH CHECK ADD FOREIGN KEY([court_id])
REFERENCES [dbo].[KORT_Courts] ([court_id])
ON DELETE CASCADE
GO
ALTER TABLE [dbo].[KORT_Courts]  WITH CHECK ADD FOREIGN KEY([venue_id])
REFERENCES [dbo].[KORT_Venues] ([venue_id])
ON DELETE CASCADE
GO
ALTER TABLE [dbo].[KORT_OpenPlayRegistrations]  WITH CHECK ADD FOREIGN KEY([session_id])
REFERENCES [dbo].[KORT_OpenPlaySessions] ([session_id])
ON DELETE CASCADE
GO
ALTER TABLE [dbo].[KORT_OpenPlayRegistrations]  WITH CHECK ADD FOREIGN KEY([user_id])
REFERENCES [dbo].[KORT_Users] ([user_id])
GO
ALTER TABLE [dbo].[KORT_OpenPlaySessions]  WITH CHECK ADD FOREIGN KEY([court_id])
REFERENCES [dbo].[KORT_Courts] ([court_id])
ON DELETE CASCADE
GO
ALTER TABLE [dbo].[KORT_OpenPlaySessions]  WITH CHECK ADD FOREIGN KEY([manager_id])
REFERENCES [dbo].[KORT_Users] ([user_id])
GO
ALTER TABLE [dbo].[KORT_Venues]  WITH CHECK ADD FOREIGN KEY([manager_id])
REFERENCES [dbo].[KORT_Users] ([user_id])
GO
ALTER TABLE [dbo].[KORT_Bookings]  WITH CHECK ADD CHECK  (([status]='Cancelled' OR [status]='Completed' OR [status]='Confirmed'))
GO
ALTER TABLE [dbo].[KORT_Courts]  WITH CHECK ADD CHECK  (([sport_type]='Tennis' OR [sport_type]='Basketball' OR [sport_type]='Badminton' OR [sport_type]='Pickleball'))
GO
ALTER TABLE [dbo].[KORT_Courts]  WITH CHECK ADD CHECK  (([status]='Maintenance' OR [status]='Active'))
GO
ALTER TABLE [dbo].[KORT_OpenPlayRegistrations]  WITH CHECK ADD CHECK  (([status]='Cancelled' OR [status]='Joined'))
GO
ALTER TABLE [dbo].[KORT_OpenPlaySessions]  WITH CHECK ADD CHECK  (([skill_level]='Advanced' OR [skill_level]='Intermediate' OR [skill_level]='Beginner' OR [skill_level]='All Levels'))
GO
ALTER TABLE [dbo].[KORT_OpenPlaySessions]  WITH CHECK ADD CHECK  (([status]='Cancelled' OR [status]='Full' OR [status]='Open'))
GO
ALTER TABLE [dbo].[KORT_Users]  WITH CHECK ADD CHECK  (([skill_level]='Pro' OR [skill_level]='Advanced' OR [skill_level]='Intermediate' OR [skill_level]='Beginner'))
GO
ALTER TABLE [dbo].[KORT_Users]  WITH CHECK ADD CHECK  (([role]='manager' OR [role]='player'))
GO
